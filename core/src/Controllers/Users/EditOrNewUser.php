<?php namespace EvolutionCMS\Controllers\Users;

use EvolutionCMS\Controllers\AbstractController;
use EvolutionCMS\Interfaces\ManagerTheme;
use EvolutionCMS\Support\AdminAccountGuard;

class EditOrNewUser extends AbstractController implements ManagerTheme\PageControllerInterface
{
    protected $view = 'page.users.message_after_save';

    /**
     * {@inheritdoc}
     */
    public function checkLocked(): ?string
    {
        return null;
    }

    /**
     * {@inheritdoc}
     */
    public function canView(): bool
    {
        return $this->managerTheme->getCore()->hasPermission('save_user');
    }

    public function process(): bool
    {
        $userData = $_POST;
        $id = false;
        if (isset($userData['id'])) {
            $id = $userData['id'];
        }
        if ($userData['newpassword'] == 1) {
            if ($userData['passwordgenmethod'] == 'g') {
                $userData['password_confirmation'] = $userData['password'] = generate_password(8);

            } else {
                $userData['password'] = $userData['specifiedpassword'];
                $userData['password_confirmation'] = $userData['confirmpassword'];
            }
        }
        $actorRole = (int) ($_SESSION['mgrRole'] ?? 0);
        if ($id !== false && $userData['mode'] != 87) {
            $targetRole = \EvolutionCMS\Models\UserAttribute::query()->where('internalKey', (int) $id)->value('role');
            if (!AdminAccountGuard::mayManageAccount($actorRole, is_null($targetRole) ? null : (int) $targetRole)) {
                webAlertAndQuit(\Lang::get('global.admin_account_protected'), $userData['mode'], $id);
                exit();
            }
        }
        // validated once, before anything is saved: the TV lookup, the reach check and setRole()
        // all receive this same id
        $newRole = null;
        if (isset($userData['role'])) {
            $newRole = \EvolutionCMS\Support\RoleGuard::postedRoleId($userData['role']);
            if ($newRole === null) {
                webAlertAndQuit(\Lang::get('global.user_role_invalid'), $userData['mode'], $id);
                exit();
            }
            $userData['role'] = $newRole;
        }
        $userData['username'] = $userData['newusername'];
        if (isset($userData['blockeduntil']) && !is_numeric($userData['blockeduntil'])) {
            $userData['blockeduntil'] = strtotime($userData['blockeduntil']);
        }
        if (isset($userData['blockedafter']) && !is_numeric($userData['blockedafter'])) {
            $userData['blockedafter'] = strtotime($userData['blockedafter']);
        }
        try {
            if ($userData['mode'] == 87) {
                $user = \UserManager::create($userData);
            } else {
                $user = \UserManager::edit($userData);
                if (isset($userData['password'])) {
                    $userData['clearPassword'] = $userData['password'];
                    $user->password = EvolutionCMS()->getPasswordHash()->HashPassword($userData['password']);
                    // A new password invalidates any outstanding recovery link.
                    $user->cachepwd = '';
                    $user->cachepwd_valid_to = null;
                    $user->save();
                }
            }
        } catch (\EvolutionCMS\Exceptions\ServiceValidationException $exception) {
            foreach ($exception->getValidationErrors() as $errors) {
                foreach ($errors as $error) {
                    webAlertAndQuit($error, $userData['mode'], $id);
                    exit();
                }
            }
            exit();
        }

        $userData['id'] = $user->getKey();

        $tvs = \EvolutionCMS\Models\SiteTmplvar::query()->distinct()
            ->select('site_tmplvars.*', 'user_values.value')
            ->join('user_role_vars', 'user_role_vars.tmplvarid', '=', 'site_tmplvars.id')
            ->leftJoin('user_values', function($query) use ($user) {

                $query->on('user_values.userid', '=', \DB::raw($user->id));
                $query->on('user_values.tmplvarid', '=', 'site_tmplvars.id');
            })
            ->where('user_role_vars.roleid', $userData['role'])
            ->get();

        $values = [];

        foreach ($tvs->toArray() as $row) {
            $value = '';

            if (isset($userData['tv' . $row['id']])) {
                $value = $userData["tv" . $row['id']];

                switch ($row['type']) {

                    case 'url': {
                        if ($userData["tv" . $row['id'] . '_prefix'] != '--') {
                            $value = str_replace([
                                "feed://",
                                "ftp://",
                                "http://",
                                "https://",
                                "mailto:"
                            ], "", $value);
                            $value = $userData["tv" . $row['id'] . '_prefix'] . $value;
                        }
                        break;
                    }

                    default:
                    {

                        if (is_array($value)) {
                            // handles checkboxes & multiple selects elements
                            $feature_insert = [];
                            foreach ($value as $featureValue => $feature_item) {
                                $feature_insert[] = $feature_item;
                            }
                            $value = implode("||", $feature_insert);
                        }

                        break;
                    }
                }
            }

            $values[$row['name']] = $value;
        }

        $userData = array_filter($userData, function ($key) {

            return !preg_match('/^tv\d/', $key);
        }, ARRAY_FILTER_USE_KEY);

        // Save User Values
        $values['id'] = $user->getKey();
        \UserManager::saveValues($values);

        // The two-factor fields are no user settings, and belong to the same people as the site-wide one.
        $secondFactor = array_intersect_key($userData, ['two_factor_override' => 1, 'two_factor_reset' => 1]);
        $userData = array_diff_key($userData, $secondFactor);
        if (EvolutionCMS()->hasPermission('security_settings')) {
            $service = EvolutionCMS()->make(\EvolutionCMS\Auth\TwoFactor::class);
            if (is_string($secondFactor['two_factor_override'] ?? null)) {
                $override = $secondFactor['two_factor_override'];
                if ($override === '' || isset($service->options()[$override])) {
                    $service->setOverride((int) $user->getKey(), $override);
                }
            }
            if (($secondFactor['two_factor_reset'] ?? '') === '1') {
                $service->reset($user);
            }
        }

        // Save User Settings
        // the form does not carry the menu order, and clearSettings() deletes whatever it does not carry
        $menuOrder = \EvolutionCMS\Support\ManagerMenuOrder::personal((int) $user->getKey());
        \UserManager::clearSettings($userData);
        \UserManager::saveSettings($userData);
        \EvolutionCMS\Support\ManagerMenuOrder::storePersonal((int) $user->getKey(), $menuOrder);

        if ($newRole !== null
            && $newRole !== (int) $user->attributes->role
            && \EvolutionCMS\Support\RoleGuard::mayAssignRole($actorRole, static fn ($key) => EvolutionCMS()->hasPermission($key), $newRole)) {
            \UserManager::setRole(['id' => $user->getKey(), 'role' => $newRole]);
        }

        $postedGroups = (isset($userData['user_groups']) && is_array($userData['user_groups'])) ? $userData['user_groups'] : [];
        $currentGroups = \EvolutionCMS\Models\MemberGroup::query()->where('member', $user->getKey())->pluck('user_group')->all();
        $actorGroups = \EvolutionCMS\Models\MemberGroup::query()->where('member', (int) ($_SESSION['mgrInternalKey'] ?? 0))->pluck('user_group')->all();
        $groups = \EvolutionCMS\Support\UserGroupGuard::authorizedGroups(
            $actorGroups,
            $currentGroups,
            $postedGroups,
            (bool) EvolutionCMS()->hasPermission('manage_groups')
        );
        \UserManager::setGroups(['id' => $user->getKey(), 'groups' => $groups]);

        if ($userData['stay'] != '') {
            $a = ($userData['stay'] == '2') ? "88&id={$user->getKey()}" : "87";
            $this->parameters['url'] = "index.php?a={$a}&r=2&stay=" . (int)$userData['stay'];
        } else {
            $this->parameters['url'] = "index.php?a=88&id={$user->getKey()}";
        }
        $this->parameters['cancel_url'] = "index.php?a=99";
        if ($userData['passwordnotifymethod'] == 'e') {
            $websignupemail_message = EvolutionCMS()->getConfig('websignupemail_message');
            $site_url = EvolutionCMS()->getConfig('site_url');
            sendMailMessageForUser($user->attributes->email, $user->username, $userData['password'], $user->attributes->fullname, $websignupemail_message, $site_url);

        }
        if ($userData['passwordnotifymethod'] == 's' && $userData['newpassword'] == 1) {
            $this->parameters['username'] = $user->username;
            $this->parameters['password'] = $userData['password'];
            // The lexicon entry carries its own <b>/<br> markup, so the message is assembled here
            // with escaped replacements and handed to the view as Htmlable. That keeps the markup
            // working while a username such as `<img src=x onerror=...>` stays inert, and it keeps
            // the exact generated password readable instead of re-escaping it in the template.
            $this->parameters['passwordMessage'] = new \Illuminate\Support\HtmlString(
                \Lang::get('global.password_msg', [
                    'username' => e($user->username),
                    'password' => e($userData['password']),
                ])
            );
            return true;
        }
        header("Location: " . $this->parameters['url']);
        exit();
    }
}
