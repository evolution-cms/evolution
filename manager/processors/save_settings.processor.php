<?php
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die("<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.");
}

if (!$modx->hasPermission('settings')) {
    $modx->webAlertAndQuit($_lang["error_no_privileges"]);
}
$defaultSettings = config('cms.settings', []);
$data = $_POST + $defaultSettings;

// lose the POST now, gets rid of quirky issue with Safari 3 - see FS#972
unset($_POST);

if ($data['friendly_urls'] === '1' && strpos($_SERVER['SERVER_SOFTWARE'], 'IIS') === false) {
    $htaccess = EVO_BASE_PATH . '.htaccess';
    $sample_htaccess = EVO_BASE_PATH . 'ht.access';
    $dir = '/' . trim(EVO_BASE_URL, '/');
    if (is_file($htaccess)) {
        $_ = file_get_contents($htaccess);
        if (strpos($_, 'RewriteBase') === false) {
            $warnings[] = $_lang["settings_friendlyurls_alert2"];
        } elseif (is_writable($htaccess)) {
            $_ = preg_replace('@RewriteBase.+@', "RewriteBase {$dir}", $_);
            if (!@file_put_contents($htaccess, $_)) {
                $warnings[] = $_lang["settings_friendlyurls_alert2"];
            }
        }
    } elseif (is_file($sample_htaccess)) {
        if (!@rename($sample_htaccess, $htaccess)) {
            $warnings[] = $_lang["settings_friendlyurls_alert"];
        } elseif (EVO_BASE_URL !== '/') {
            $_ = file_get_contents($htaccess);
            $_ = preg_replace('@RewriteBase.+@', "RewriteBase {$dir}", $_);
            if (!@file_put_contents($htaccess, $_)) {
                $warnings[] = $_lang["settings_friendlyurls_alert2"];
            }
        }
    }
}

$themeDir = \EvolutionCMS\Facades\ManagerTheme::getThemeDir();
foreach ([\EvolutionCMS\ManagerTheme::CSS_BUNDLE, \EvolutionCMS\ManagerTheme::EVENT_CSS_BUNDLE] as $bundle) {
    $themeCssCache = $themeDir . $bundle;
    if (file_exists($themeCssCache)) {
        unlink($themeCssCache);
    }
}

$data['filemanager_path'] = str_replace('[(base_path)]', EVO_BASE_PATH, $data['filemanager_path']);
$data['rb_base_dir'] = str_replace('[(base_path)]', EVO_BASE_PATH, $data['rb_base_dir']);

if (isset($data) && count($data) > 0) {
    if (isset($data['manager_language'])) {
        if (\EvolutionCMS\Support\ManagerLanguage::exists($data['manager_language'])) {
            include EVO_CORE_PATH . 'lang/' . $data['manager_language'] . '/global.php';
            $data['lang_code'] = $data['manager_language'];
        }
    }
    $mayEditSecurity = $modx->hasPermission('security_settings');
    foreach (array_keys($data) as $k) {
        if (strcasecmp((string) $k, 'sys_files_checksum') === 0) {
            unset($data[$k]);
        }
    }
    // Stored rows, factory defaults (merged into the config), the gated and the derived names:
    // each is stored under its own spelling only, even before a row exists.
    $knownSettingNames = array_merge(
        \EvolutionCMS\Models\SystemSetting::query()->pluck('setting_name')->all(),
        array_map('strval', array_keys($modx->config)),
        \EvolutionCMS\Support\SecuritySettings::GATED,
        ['sys_files_checksum']
    );
    if ($mayEditSecurity) {
        $data['sys_files_checksum'] = $modx->getManagerApi()->getSystemChecksum(
            (string) ($data['check_files_onlogin'] ?? $modx->getConfig('check_files_onlogin', ''))
        );
    }
    // Without the permission check_files_onlogin (gated below) and its checksum stay as stored,
    // whatever the request carries.
    // Switching server_offset_time between automatic and a number rewrites the stored times below.
    $previousServerOffset = \EvolutionCMS\Models\SystemSetting::query()
        ->where('setting_name', \EvolutionCMS\Support\ServerOffset::SETTING)
        ->value('setting_value');
    foreach ($data as $k => $v) {
        if (isset($defaultSettings[$k])) {
            continue;
        }

        if (!\EvolutionCMS\Support\SystemSettingName::storable((string) $k, $knownSettingNames)) {
            continue;
        }

        // The Security tab (ACL toggles, eval and login hardening) needs its own permission on top
        // of `settings`; skip those keys without it so a crafted POST cannot set them. The form also
        // hides the tab, so an ordinary save never carries them.
        if (!$mayEditSecurity && \EvolutionCMS\Support\SecuritySettings::isGated($k)) {
            continue;
        }

        switch ($k) {
            case 'settings_version':
                if ($modx->getVersionData('version') != $data['settings_version']) {
                    $modx->logEvent(17, 2, '<pre>' . var_export($data['settings_version'], true) . '</pre>', 'fake settings_version');
                    $v = $modx->getVersionData('version');
                }
                break;
            case 'error_page':
            case 'unauthorized_page':
                if (trim($v) == '' || !is_numeric($v)) {
                    $v = $data['site_start'];
                }
                break;
            case 'lst_custom_contenttype':
            case 'txt_custom_contenttype':
                // Skip these
                $k = '';
                break;
            case '_token':
                // The CSRF field travels with the form but is not a setting.
                $k = '';
                break;
            case 'rb_base_dir':
            case 'filemanager_path':
                $v = \EvolutionCMS\Support\SystemSettingPathNormalizer::normalizeStorageValue($k, $v, EVO_BASE_PATH);
                break;
            case 'rb_base_url':
                $v = trim($v);
                $v = rtrim($v, '/') . '/';
                break;
            case 'manager_language':
                $v = \EvolutionCMS\Support\ManagerLanguage::resolve($v);
                break;
            case \EvolutionCMS\Auth\TwoFactor::SETTING:
                $secondFactor = $modx->make(\EvolutionCMS\Auth\TwoFactor::class);
                $v = is_string($v) ? $v : '';
                if ($v === $secondFactor->siteMethod()) {
                    break;
                }
                // Whoever turns a method on for everybody has to have passed it: a mail server that
                // does not send or a clock that is off would lock the whole site out.
                if (!isset($secondFactor->options()[$v])
                    || !($modx->make('UserManager') instanceof \EvolutionCMS\Auth\PipelineUserManager)
                    || ($v !== \EvolutionCMS\Auth\TwoFactor::OFF && !$secondFactor->isConfirmed((int) $modx->getLoginUserID('mgr'), $v))) {
                    $_SESSION['SystemAlertMsgQueque'][] = e($_lang['two_factor_confirm_first'])
                        . ' <a href="index.php?a=202" target="main">' . e($_lang['two_factor_own_page']) . '</a>';
                    $k = '';
                    $v = $secondFactor->siteMethod();
                }
                break;
            case 'site_timezone':
                $v = \EvolutionCMS\Support\SiteTimezone::resolve($v);
                break;
            case 'server_offset_time':
                // empty is automatic, anything else whole seconds from UTC
                $v = \EvolutionCMS\Support\ServerOffset::isAutomatic($v) ? '' : (string) (int) $v;
                break;
            case 'smtppw':
                if ($v !== '********************' && $v !== '') {
                    $v = trim($v);
                    $v = base64_encode($v) . substr(str_shuffle('abcdefghjkmnpqrstuvxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 7);
                    $v = str_replace('=', '%', $v);
                } elseif ($v === '********************') {
                    $k = '';
                }
                break;
            default:
                break;
        }
        $v = is_array($v) ? implode(",", $v) : $v;

        $modx->config[$k] = $v;

        if (!empty($k)) {
            \EvolutionCMS\Models\SystemSetting::query()->updateOrCreate(['setting_name' => $k], ['setting_value' => $v]);
        }
    }

    if (array_key_exists(\EvolutionCMS\Support\ServerOffset::SETTING, $data)
        && !isset($defaultSettings[\EvolutionCMS\Support\ServerOffset::SETTING])
    ) {
        $convertedTimes = \EvolutionCMS\Support\ServerOffset::convertStoredTimes(
            \Illuminate\Support\Facades\DB::connection(),
            $previousServerOffset,
            $data[\EvolutionCMS\Support\ServerOffset::SETTING],
            $modx->config['site_timezone'] ?? null
        );
        if ($convertedTimes > 0) {
            $modx->logEvent(0, 1, sprintf(
                'server_offset_time changed from %s to %s: %d scheduled publish dates and event log times converted.',
                \EvolutionCMS\Support\ServerOffset::isAutomatic($previousServerOffset) ? 'automatic' : (int) $previousServerOffset . ' s',
                \EvolutionCMS\Support\ServerOffset::isAutomatic($data[\EvolutionCMS\Support\ServerOffset::SETTING]) ? 'automatic' : (int) $data[\EvolutionCMS\Support\ServerOffset::SETTING] . ' s',
                $convertedTimes
            ), 'System settings');
        }
    }

    // Reset Template Pages
    if (isset($data['reset_template'])) {
        $newtemplate = (int) $data['default_template'];
        $oldtemplate = (int) $data['old_template'];
        $reset = $data['reset_template'];
        if ($reset == 1) {
            \EvolutionCMS\Models\SiteContent::where('type', 'document')->update(['template' => $newtemplate]);
        } else if ($reset == 2) {
            \EvolutionCMS\Models\SiteContent::where('template', $oldtemplate)->update(['template' => $newtemplate]);
        }
    }

    // empty cache
    $modx->clearCache('full');
}

// redirect/stay options
if ($data['stay'] != '') {
    $header = "Location: index.php?a=17&stay=" . $data['stay'];
} else {
    $header = "Location: index.php?a=7&r=10";
}
header($header);
