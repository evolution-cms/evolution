<?php
if( ! defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die("<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.");
}
if (!evo()->hasPermission('file_manager')) {
    evo()->webAlertAndQuit($_lang["error_no_privileges"]);
}
$token_check = checkToken();
$newToken = makeToken();
$tokenRefusedMessage = '<span class="warning"><b>' . e(\EvolutionCMS\Support\CsrfMessage::text()) . '</b></span><br /><br />';
// settings
$theme_image_path = EVO_MANAGER_URL . 'media/style/' . evo()->getConfig('manager_theme') . '/images/';
$excludes = [
    '.',
    '..',
    '.svn',
    '.git',
    '.idea'
];
$alias_suffix = (!empty($friendly_url_suffix)) ? ',' . ltrim($friendly_url_suffix, '.') : '';
$editablefiles = explode(',', 'txt,php,tpl,less,sass,scss,shtml,html,htm,xml,js,css,pageCache,htaccess,json,ini' . $alias_suffix);
$inlineviewablefiles = explode(',', 'log,txt,php,tpl,less,sass,scss,html,htm,xml,js,css,pageCache,htaccess,json,ini' . $alias_suffix);
$viewablefiles = explode(',', 'jpg,gif,png,ico');
$editablefiles = add_dot($editablefiles);
$inlineviewablefiles = add_dot($inlineviewablefiles);
$viewablefiles = add_dot($viewablefiles);
$protected_path = fileManagerProtectedPaths();
// Mod added by Raymond
$enablefileunzip = true;
$enablefiledownload = true;
$newfolderaccessmode = octdec(evo()->getConfig('new_folder_permissions', '0777'));
$new_file_permissions = octdec(evo()->getConfig('new_file_permissions', '0666'));
// End Mod - by Raymond
// make arrays from the file upload settings
$upload_files = explode(',', evo()->getConfig('upload_files', ''));
$upload_images = explode(',', evo()->getConfig('upload_images', ''));
$upload_media = explode(',', evo()->getConfig('upload_media', ''));
// now merge them
$uploadablefiles = array_merge($upload_files, $upload_images, $upload_media);
$uploadablefiles = add_dot($uploadablefiles);
$upload_maxsize = evo()->getConfig('upload_maxsize');
$filemanager_path = fileManagerRoot();
if ($filemanager_path === null) {
    fileManagerLogDenied(null, null, 'the file manager root does not resolve');
    evo()->webAlertAndQuit($_lang["files_access_denied"]);
}
$base_path = rtrim(str_replace('\\', '/', realpath(EVO_BASE_PATH)), '/');
// end settings
// get the current work directory
$requested_path = ltrim(isset($_REQUEST['path']) ? $_REQUEST['path'] : '', '/');
$resolvedCurrentPath = fileManagerResolvePath($filemanager_path, $requested_path);
$fullpath = $resolvedCurrentPath['path'] ?? false;
$selFile = '';
if (is_file($fullpath)) {
    $selFile = $requested_path;
    $startpath = rtrim((string) fileManagerCanonicalPath(dirname($fullpath)), '/');
} elseif (is_dir($fullpath)) {
    $startpath = $fullpath;
} else {
    $startpath = $filemanager_path;
}
if ($startpath === false
    || !\EvolutionCMS\Support\FileManagerAccess::isWithin($filemanager_path, $startpath)
    || !is_readable($startpath)) {
    fileManagerLogDenied();
    evo()->webAlertAndQuit($_lang["files_access_denied"]);
}
// before any action runs: every one of them works on $startpath or an entry in it
if (fileManagerPathIsProtected($startpath, $protected_path)) {
    fileManagerLogDenied(null, null, 'protected folder');
    evo()->webAlertAndQuit($_lang["files.dynamic.php2"]);
}
// Raymond: get web start path for showing pictures
$relative_path = ltrim(substr($startpath, strlen($filemanager_path)), '/');

// Resource Groups support for files
$fileAccessEnabled = evo()->getConfig('use_udperms');
$showFileGroups = $fileAccessEnabled && evo()->hasAnyPermissions(['manage_groups', 'manage_document_permissions']);
$allDocGroups = [];
$userGroups = fileManagerUserGroupIds();
$fileGroupsMap = [];
if ($fileAccessEnabled) {
    $scanPaths = [$relative_path];
    if ($requested_path !== '') {
        $acc = '';
        foreach (explode('/', $requested_path) as $part) {
            $acc = $acc !== '' ? $acc . '/' . $part : $part;
            $scanPaths[] = $acc;
        }
    }
    $scanItems = @scandir($startpath);
    if ($scanItems) {
        foreach ($scanItems as $scanItem) {
            if ($scanItem === '.' || $scanItem === '..') {
                continue;
            }
            $scanPaths[] = ltrim(substr(str_replace('\\', '/', $startpath . '/' . $scanItem), strlen($filemanager_path)), '/');
        }
    }
    $fileGroupsMap = fileManagerRestrictionMap(array_unique(array_filter($scanPaths, static fn ($path) => $path !== null)));
}
if ($relative_path !== '' && !fileManagerIsAccessible($relative_path, $userGroups, $fileGroupsMap)) {
    fileManagerLogDenied();
    evo()->webAlertAndQuit($_lang["files_access_denied"]);
}
if ($showFileGroups) {
    $allDocGroups = \EvolutionCMS\Models\DocumentgroupName::orderBy('name')->get();
}
$currentPathWritable = is_writable($startpath) && fileManagerIsAccessible($relative_path, $userGroups, $fileGroupsMap);

if (!function_exists('fileManagerDirectoryZipPaths')) {
    function fileManagerDirectoryZipPaths(string $filemanagerPath, string $relativePath): array
    {
        $hash = sha1(rtrim(str_replace('\\', '/', EVO_BASE_PATH), '/') . '|' . rtrim($filemanagerPath, '/') . '|' . trim($relativePath, '/'));
        $base = rtrim(str_replace('\\', '/', sys_get_temp_dir()), '/') . '/evo-file-manager-directory-' . $hash;

        return [
            'lock' => $base . '.lock',
            'zip' => $base . '.zip',
        ];
    }
}

if (!function_exists('fileManagerDirectoryZipName')) {
    function fileManagerDirectoryZipName(string $filemanagerPath, string $relativePath): string
    {
        $name = basename($relativePath !== '' ? $relativePath : $filemanagerPath);
        $name = preg_replace('/[^\w.-]+/', '-', $name);
        $name = trim($name, '.-');

        return ($name !== '' ? $name : 'files') . '.zip';
    }
}

if (!function_exists('fileManagerDirectoryZipExists')) {
    function fileManagerDirectoryZipExists(array $zipPaths): bool
    {
        return is_file($zipPaths['lock']) || is_file($zipPaths['zip']);
    }
}

if (!function_exists('fileManagerDeleteDirectoryZip')) {
    function fileManagerDeleteDirectoryZip(array $zipPaths): void
    {
        foreach ([$zipPaths['zip'], $zipPaths['lock']] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}

$directoryZipPaths = fileManagerDirectoryZipPaths($filemanager_path, $relative_path);
$directoryZipMessage = '';
$directoryZipBlocked = evo()->getConfig('denyZipDownload')
    || fileManagerPathIsProtected($startpath, $protected_path)
    || !class_exists('ZipArchive')
    || !is_readable($startpath);
if (get_by_key($_REQUEST, 'mode') == 'deletezip') {
    if ($token_check) {
        fileManagerDeleteDirectoryZip($directoryZipPaths);
        $directoryZipMessage = '<span class="success"><b>' . $_lang['files_zip_deleted'] . '</b></span><br /><br />';
    } else {
        $directoryZipMessage = $tokenRefusedMessage;
    }
} elseif (get_by_key($_REQUEST, 'mode') == 'downloadzip') {
    if (!$token_check) {
        $directoryZipMessage = $tokenRefusedMessage;
    } elseif ($directoryZipBlocked) {
        $directoryZipMessage = '<span class="warning"><b>' . $_lang['files_zip_unavailable'] . '</b></span><br /><br />';
    } elseif (fileManagerDirectoryZipExists($directoryZipPaths)) {
        $directoryZipMessage = '<span class="warning"><b>' . $_lang['files_zip_in_progress'] . '</b></span><br /><br />';
    } else {
        $lockHandle = @fopen($directoryZipPaths['lock'], 'x');
        if ($lockHandle === false) {
            $directoryZipMessage = '<span class="warning"><b>' . $_lang['files_zip_in_progress'] . '</b></span><br /><br />';
        } else {
            fclose($lockHandle);
            // $fileGroupsMap only covers this folder's own entries; the archive walks the whole subtree
            $subtreeGroupsMap = fileManagerSubtreeRestrictionMap($relative_path);
            if (fileManagerCreateDirectoryZip($startpath, $relative_path, $filemanager_path, $directoryZipPaths['zip'], $userGroups, $subtreeGroupsMap, $protected_path)) {
                register_shutdown_function('fileManagerDeleteDirectoryZip', $directoryZipPaths);
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . fileManagerDirectoryZipName($filemanager_path, $relative_path) . '"');
                header('Content-Length: ' . filesize($directoryZipPaths['zip']));
                header('X-Content-Type-Options: nosniff');
                readfile($directoryZipPaths['zip']);
                exit;
            }
            fileManagerDeleteDirectoryZip($directoryZipPaths);
            $directoryZipMessage = '<span class="warning"><b>' . $_lang['files_zip_failed'] . '</b></span><br /><br />';
        }
    }
}
?>
    <script type="text/javascript">
        // A folder name may hold < > " ' (newfolder only strips slashes), so the path is emitted as
        // a JSON string literal - addslashes did not stop a name from closing the <script> block.
        var current_path = <?= js_json((string) $relative_path) ?>;
        function viewfile(url) {
            var el = document.getElementById('imageviewer');
            var img = document.createElement('img');
            img.src = url;
            el.replaceChildren(img);
            el.style.display = 'block'
        }
        function setColor(o, state) {
            if (!o){return;}
            if (state && o.style) {
                o.style.backgroundColor = '#eeeeee';
            } else if (o.style) {
                o.style.backgroundColor = 'transparent';
            }
        }
        function confirmDelete() {
            return confirm("<?= $_lang['confirm_delete_file'] ?>");
        }
        function confirmDeleteFolder(status) {
            if (status !== 'file_exists') {
                return confirm("<?= $_lang['confirm_delete_dir'] ?>");
            } else {
                return confirm("<?= $_lang['confirm_delete_dir_recursive'] ?>");
            }
        }
        function confirmUnzip() {
            return confirm("<?= $_lang['confirm_unzip_file'] ?>");
        }
        function unzipFile(file) {
            if (confirmUnzip()) {
                window.location.href = "index.php?a=31&mode=unzip&path=" + current_path + '&file=' + file + "&token=<?= $newToken;?>";
                return false;
            }
        }
        function getFolderName(a) {
            var f = window.prompt("<?= $_lang['files_dynamic_new_file_name'] ?>", '');
            if (f) a.href += encodeURI(f);
            return !!(f);
        }
        function getFileName(a) {
            var f = window.prompt("<?= $_lang['files_dynamic_new_file_name'] ?>", '');
            if (f) a.href += encodeURI(f);
            return !!(f);
        }
        function deleteFolder(folder, status) {
            if (confirmDeleteFolder(status)) {
                window.location.href = "index.php?a=31&mode=deletefolder&path=" + current_path + "&folderpath=" + (current_path ? current_path + '/' : '') + folder + "&token=<?= $newToken;?>";
                return false;
            }
        }
        function deleteFile(file) {
            if (confirmDelete()) {
                window.location.href = "index.php?a=31&mode=delete&path=" + (current_path ? current_path + '/' : '') + file + "&token=<?= $newToken;?>";
                return false;
            }
        }
        function duplicateFile(file) {
            var newFilename = prompt("<?= $_lang["files_dynamic_new_file_name"] ?>", file);
            if (newFilename !== null && newFilename !== file) {
                window.location.href = "index.php?a=31&mode=duplicate&path=" + (current_path ? current_path + '/' : '') + file + "&newFilename=" + newFilename + "&token=<?= $newToken;?>";
            }
        }
        function copyFolder(dir) {
            var name = decodeURIComponent(dir.replace(/\+/g, ' '));
            var newDirname = prompt(<?= js_json($_lang['files_dynamic_copy_folder_name']) ?>, name + '-copy');
            if (newDirname !== null && newDirname !== '' && newDirname !== name) {
                window.location.href = "index.php?a=31&mode=copyFolder&path=" + encodeURIComponent(current_path) + '&dirname=' + dir + "&newDirname=" + encodeURIComponent(newDirname) + "&token=<?= $newToken;?>";
            }
        }
        function deleteLink(name) {
            if (confirm(<?= js_json($_lang['files_link_confirm_delete']) ?>)) {
                window.location.href = "index.php?a=31&mode=deletelink&path=" + encodeURIComponent(current_path) + "&name=" + name + "&token=<?= $newToken;?>";
            }
        }
        function renameFolder(dir) {
            var newDirname = prompt("<?= $_lang["files_dynamic_new_folder_name"] ?>", dir);
            if (newDirname !== null && newDirname !== dir) {
                window.location.href = "index.php?a=31&mode=renameFolder&path=" + current_path + '&dirname=' + dir + "&newDirname=" + newDirname + "&token=<?= $newToken;?>";
            }
        }
        function renameFile(file) {
            var newFilename = prompt("<?= $_lang["files_dynamic_new_file_name"] ?>", file);
            if (newFilename !== null && newFilename !== file) {
                window.location.href = "index.php?a=31&mode=renameFile&path=" + (current_path ? current_path + '/' : '') + file + "&newFilename=" + newFilename + "&token=<?= $newToken;?>";
            }
        }
    </script>
    <h1>
        <i class="<?= $_style['icon_folder_open'] ?>"></i><?= $_lang['manage_files'] ?>
    </h1>
    <div id="actions">
        <div class="btn-group">
            <?php if (get_by_key($_POST, 'mode') == 'save' || get_by_key($_GET, 'mode') == 'edit') : ?>
                <a class="btn btn-success" href="javascript:;" onclick="documentDirty=false;document.editFile.submit();">
                    <i class="<?= $_style["icon_save"] ?>"></i><span><?= $_lang['save'] ?></span>
                </a>
            <?php endif ?>
            <?php if (in_array(get_by_key($_REQUEST, 'mode'), ['groups', 'savegroups'])) : ?>
                <a class="btn btn-success" href="javascript:;" onclick="documentDirty=false;document.fileGroupsForm.submit();">
                    <i class="<?= $_style["icon_save"] ?>"></i><span><?= $_lang['save'] ?></span>
                </a>
            <?php endif ?>
            <?php
            if (isset($_GET['mode']) && $_GET['mode'] !== 'drill') {
                $href = 'a=31&path=' . urlencode($_REQUEST['path']);
            } else {
                $href = 'a=2';
            }
            if ($currentPathWritable) {
                $ph = [];
                $ph['style_path'] = $theme_image_path;
                $tpl = '<a class="btn btn-secondary" href="[+href+]" onclick="return getFolderName(this);"><i class="[+image+]"></i><span>[+subject+]</span></a>';
                $ph['image'] = $_style['icon_folder_open'];
                $ph['subject'] = $_lang['add_folder'];
                $ph['href'] = 'index.php?a=31&mode=newfolder&path=' . urlencode($relative_path) . '&token=' . $newToken . '&name=';
                $_ = parsePlaceholder($tpl, $ph);

                $tpl = '<a class="btn btn-secondary" href="[+href+]" onclick="return getFileName(this);"><i class="[+image+]"></i><span>' . $_lang['files.dynamic.php1'] . '</span></a>';
                $ph['image'] = $_style['icon_document'];
                $ph['href'] = 'index.php?a=31&mode=newfile&path=' . urlencode($relative_path) . '&token=' . $newToken . '&name=';
                $_ .= parsePlaceholder($tpl, $ph);
                echo $_;
            }
            ?>
            <a id="Button5" class="btn btn-secondary" href="javascript:;" onclick="documentDirty=false;document.location.href='index.php?<?= $href ?>';">
                <i class="<?= $_style["icon_cancel"] ?>"></i><span><?= $_lang['cancel'] ?></span>
            </a>
        </div>
    </div>
    <div id="ManageFiles">
        <div class="container breadcrumbs">
            <?php
            // Fix: Add token check for uploads
            if (!empty($_FILES['userfile'])) {
                if ($token_check) {
                    $information = fileupload();
                } else {
                    echo $tokenRefusedMessage;
                }
            } elseif (get_by_key($_POST, 'mode') == 'save') {
                if ($token_check) {
                    echo textsave();
                } else {
                    echo $tokenRefusedMessage;
                }
            } elseif (get_by_key($_REQUEST, 'mode') == 'delete') {
                if ($token_check) {
                    echo delete_file();
                } else {
                    echo $tokenRefusedMessage;
                }
            } elseif (get_by_key($_POST, 'mode') == 'deletemany') {
                // the entries selected in the listing, each through its own delete action's checks
                if (!$token_check) {
                    echo $tokenRefusedMessage;
                } elseif (!$currentPathWritable) {
                    echo fileManagerDenied();
                } else {
                    echo fileManagerDeleteSelectionRequest($_POST, $filemanager_path, $startpath, $relative_path, $userGroups, $protected_path);
                }
            } elseif (get_by_key($_POST, 'mode') == 'savegroups') {
                if ($token_check) {
                    if ($showFileGroups) {
                        // Rows are keyed by the resolved path, so a/../b must be stored and checked as b
                        $groupsTarget = fileManagerResolvePath($filemanager_path, $_POST['groupspath'] ?? $_POST['path'] ?? '');
                        $groupsTargetPath = $groupsTarget['relative'] ?? '';
                        // and by the site-wide root, whatever this manager's own root is
                        $groupsKey = $groupsTarget === null ? null : fileManagerAclKey($groupsTargetPath);
                        if ($groupsKey === null) {
                            echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                        } elseif (!fileManagerIsAccessible($groupsTargetPath, $userGroups)) {
                            echo fileManagerDenied();
                        } else {
                            $submittedGroups = isset($_POST['docgroups']) ? (array)$_POST['docgroups'] : [];
                            $chkAllFiles = isset($_POST['chkallfiles']) && $_POST['chkallfiles'] === 'on';
                            $canManageAllGroups = evo()->hasPermission('manage_groups');
                            $groupsDenied = false;
                            $existingFG = \EvolutionCMS\Models\FileGroup::query()->where('file', $groupsKey)->get();
                            $existingGroupIds = $existingFG->pluck('document_group')->map(static fn ($groupId) => (int)$groupId)->all();
                            $manageableExistingGroups = $canManageAllGroups
                                ? $existingGroupIds
                                : array_values(array_intersect($existingGroupIds, $userGroups));

                            if (!$canManageAllGroups && count($manageableExistingGroups) !== count($existingGroupIds)) {
                                echo fileManagerDenied();
                            } elseif ($chkAllFiles && !$canManageAllGroups) {
                                echo fileManagerDenied();
                            } elseif ($chkAllFiles) {
                                // Make public: only full group managers may remove all restrictions
                                \EvolutionCMS\Models\FileGroup::query()->where('file', $groupsKey)->delete();
                            } else {
                                // Determine which group IDs are submitted
                                $submittedGroupIds = [];
                                $insertRows = [];
                                foreach ($submittedGroups as $val) {
                                    $parts = explode(',', $val);
                                    $gid = (int)$parts[0];
                                    if (!$canManageAllGroups && !in_array($gid, $userGroups)) {
                                        continue;
                                    }
                                    $submittedGroupIds[] = $gid;
                                    if (!in_array($gid, $existingGroupIds)) {
                                        $insertRows[] = ['document_group' => $gid, 'file' => $groupsKey];
                                    }
                                }

                                // Delete removed groups only from the set the current user manages
                                $toDelete = array_diff($manageableExistingGroups, $submittedGroupIds);
                                $remainingGroups = array_merge(array_diff($existingGroupIds, $toDelete), $submittedGroupIds);

                                if (!$canManageAllGroups && !empty($toDelete) && $remainingGroups === []) {
                                    // dropping the last group makes the file public: that is "make public"
                                    echo fileManagerDenied();
                                    $groupsDenied = true;
                                } else {
                                    if (!empty($toDelete)) {
                                        \EvolutionCMS\Models\FileGroup::query()->where('file', $groupsKey)
                                            ->whereIn('document_group', $toDelete)
                                            ->delete();
                                    }

                                    // Insert new entries
                                    if (!empty($insertRows)) {
                                        \EvolutionCMS\Models\FileGroup::query()->insertOrIgnore($insertRows);
                                    }
                                }
                            }
                            if (!$groupsDenied) {
                                echo '<span class="success"><b>' . $_lang['file_groups_saved'] . '</b></span><br /><br />';
                            }
                            $_REQUEST['mode'] = 'groups';
                        }
                    }
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            echo $directoryZipMessage;
            $tpl = '<i class="[+image+] FilesTopFolder"></i>[+subject+]';
            $ph = [];
            $ph['style_path'] = $theme_image_path;
            // To Top Level with folder icon to the left
            if ($startpath == $filemanager_path || $startpath . '/' == $filemanager_path) {
                $ph['image'] = '' . $_style['icon_folder_open'] . '';
                $ph['subject'] = '<span>Top</span>';
            } else {
                $ph['image'] = '' . $_style['icon_folder_open'] . '';
                $ph['subject'] = '<a href="index.php?a=31&mode=drill&path=">Top</a>/';
            }
            echo parsePlaceholder($tpl, $ph);
            $topic_path = $relative_path;
            if ($topic_path == '') {
                $topic_path = '/';
            } else {
                $pieces = explode('/', rtrim($topic_path, '/'));
                $path = '';
                $count = count($pieces);
                foreach ($pieces as $i => $v) {
                    if (empty($v)) {
                        continue;
                    }
                    $path .= $v . '/';
                    if (1 < $count) {
                        $href = 'index.php?a=31&mode=drill&path=' . urlencode(rtrim($path, '/'));
                        $pieces[$i] = '<a href="' . $href . '">' . trim($v, '/') . '</a>';
                    } else {
                        $pieces[$i] = '<span>' . trim($v, '/') . '</span>';
                    }
                    $count--;
                }
                $topic_path = implode('/', $pieces);
            }
            echo $topic_path;
            ?>
        </div>
        <?php
        // check to see user isn't trying to move below the document_root
        // Existing check replaced with realpath check above

        // Unzip .zip files - by Raymond
        if ($enablefileunzip && get_by_key($_REQUEST, 'mode') == 'unzip' && $currentPathWritable) {
            if ($token_check) {
                $zipTarget = fileManagerResolvePath($filemanager_path, $relative_path . '/' . ($_REQUEST['file'] ?? ''));
                if ($zipTarget === null || !is_file($zipTarget['path'])) {
                    echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                } elseif (!fileManagerIsAccessible($zipTarget['relative'], $userGroups)
                    || fileManagerPathIsProtected($zipTarget['path'], $protected_path)
                    || !is_readable($zipTarget['path'])) {
                    // Unpacking a restricted archive into this folder would publish its contents here
                    echo fileManagerDenied();
                } elseif (($refusal = fileManagerAskBefore('OnBeforeFileBrowserUnzip', $unzipEvent = [
                    'filepath' => $startpath,
                    'filename' => basename($zipTarget['path']),
                ])) !== null) {
                    echo $refusal;
                } else {
                    $createdFiles = [];
                    $archiveLinks = [];
                    $writtenFiles = [];
                    $success = fileManagerExtractZip(
                        $zipTarget['path'],
                        $startpath,
                        $protected_path,
                        0777,
                        fileManagerZipWriteGuard($filemanager_path, $startpath),
                        $createdFiles,
                        $archiveLinks,
                        $writtenFiles
                    );
                    if ($writtenFiles !== []) {
                        // every file it wrote, new or replaced, even when a later entry failed
                        evo()->invokeEvent('OnFileBrowserUnzip', $unzipEvent + ['files' => $writtenFiles]);
                    }
                    if (!$success) {
                        echo '<span class="warning"><b>' . $_lang['file_unzip_fail'] . '</b></span><br /><br />';
                    } else {
                        echo '<span class="success"><b>' . $_lang['file_unzip'] . '</b></span><br /><br />';
                        if (!empty($archiveLinks)) {
                            echo '<span class="warning"><b>' . e($_lang['file_unzip_links_skipped']) . '</b><br />'
                                . fileManagerLinkList($filemanager_path, $startpath, $archiveLinks) . '</span><br />';
                        }
                        if ($showFileGroups) {
                            $dirRelPath = $relative_path;
                            $dirGroupIds = fileManagerEffectiveGroupIds($dirRelPath, $fileGroupsMap);
                            if (!empty($dirGroupIds)) {
                                // only what this archive created: a file it did not touch, or was refused
                                // permission to replace, must not gain the folder's groups
                                $insertRows = [];
                                foreach ($createdFiles as $fp) {
                                    $relP = fileManagerAclKey(ltrim(substr(str_replace('\\', '/', $fp), strlen($filemanager_path)), '/'));
                                    if ($relP === null) {
                                        continue;
                                    }
                                    foreach ($dirGroupIds as $gid) {
                                        $insertRows[] = ['document_group' => $gid, 'file' => $relP];
                                    }
                                }
                                if (!empty($insertRows)) {
                                    \EvolutionCMS\Models\FileGroup::query()->insertOrIgnore($insertRows);
                                }
                            }
                        }
                    }
                }
            } else {
                echo $tokenRefusedMessage;
            }
        }
        // End Unzip - Raymond
        // New Folder & Delete Folder option - Raymond
        if ($currentPathWritable) {
            // Delete Folder
            if (get_by_key($_REQUEST, 'mode') == 'deletefolder') {
                if ($token_check) {
                    echo fileManagerDeleteFolder($filemanager_path, (string) ($_REQUEST['folderpath'] ?? ''), $userGroups, $protected_path);
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Create folder here
            if (get_by_key($_REQUEST, 'mode') == 'newfolder') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $foldername = str_replace([ '..\\', '../', '\\', '/' ], '', $_REQUEST['name']);
                    $newdir = $startpath . '/' . $foldername;
                    $folderEvent = ['element' => 'dir', 'filepath' => $startpath, 'filename' => $foldername];
                    if (!$currentPathWritable) {
                        echo fileManagerDenied();
                    } elseif (!fileManagerIsNewWriteTarget($filemanager_path, $newdir)) {
                        // an existing name is refused: chmod below would follow a symlinked folder
                        echo '<span class="warning"><b>', $_lang['file_folder_not_created'], '</b></span><br /><br />';
                    } elseif (($refusal = fileManagerAskBefore('OnBeforeFileBrowserNewFolder', $folderEvent)) !== null) {
                        echo $refusal;
                    } elseif (!@mkdir($newdir, 0777)) {
                        echo '<span class="warning"><b>', $_lang['file_folder_not_created'], '</b></span><br /><br />';
                    } else {
                        evo()->invokeEvent('OnFileBrowserNewFolder', $folderEvent);
                        if (!@chmod($newdir, $newfolderaccessmode)) {
                            echo '<span class="warning"><b>' . $_lang['file_folder_chmod_error'] . '</b></span><br /><br />';
                        } else {
                            echo '<span class="success"><b>' . $_lang['file_folder_created'] . '</b></span><br /><br />';
                        }
                    }
                    umask($old_umask);
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Create file here
            if (get_by_key($_REQUEST, 'mode') == 'newfile') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $filename = str_replace([ '..\\', '../', '\\', '/' ], '', $_REQUEST['name']);
                    if (!$currentPathWritable) {
                        echo fileManagerDenied();
                    } elseif (!checkExtension($filename)) {
                        echo '<span class="warning"><b>' . $_lang['files_filetype_notok'] . '</b></span><br /><br />';
                    } elseif (preg_match('@(\\\\|\/|\:|\;|\,|\*|\?|\"|\<|\>|\||\?)@', $filename) !== 0) {
                        echo $_lang['files.dynamic.php3'];
                    } elseif (($refusal = fileManagerAskBefore('OnBeforeFileBrowserNewFile', $fileEvent = [
                        'element'  => 'file',
                        'filepath' => $startpath,
                        'filename' => $filename,
                    ])) !== null) {
                        echo $refusal;
                    } else {
                        if (!fileManagerCreateFile($filemanager_path, $startpath . '/' . $filename)) {
                            echo '<span class="warning"><b>', $_lang['file_folder_not_created'], '</b></span><br /><br />';
                        } else {
                            echo $_lang['files.dynamic.php4'];
                            evo()->invokeEvent('OnFileBrowserNewFile', $fileEvent);
                        }
                        umask($old_umask);
                    }
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Duplicate file here
            if (get_by_key($_REQUEST, 'mode') == 'duplicate') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $fileTarget = fileManagerResolvePath($filemanager_path, $_REQUEST['path'] ?? '');
                    $filename = $fileTarget['path'] ?? '';
                    if ($fileTarget === null || !is_file($filename)) {
                        echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                    } elseif (!fileManagerCanModifyExistingPath($fileTarget['relative'], $userGroups) || !is_writable($filename)) {
                        echo fileManagerDenied();
                    } else {
                        $newFilename = str_replace([ '..\\', '../', '\\', '/' ], '', $_REQUEST['newFilename']);
                        // the file browser's events for a copy, with the same parameters
                        $copyEvent = ['oldpath' => $filename, 'filename' => $newFilename, 'newpath' => dirname($filename)];
                        if (($refusal = fileManagerAskBefore('OnBeforeFileBrowserCopy', $copyEvent)) !== null) {
                            echo $refusal;
                        } elseif (!checkExtension($newFilename)) {
                            echo '<span class="warning"><b>' . $_lang['files_filetype_notok'] . '</b></span><br /><br />';
                        } elseif (preg_match('@(\\\\|\/|\:|\;|\,|\*|\?|\"|\<|\>|\||\?)@', $newFilename) !== 0) {
                            echo $_lang['files.dynamic.php3'];
                        } else {
                            // Fix: Copy to same directory, not base path
                            $newpath = dirname($filename) . '/' . $newFilename;
                            // the copy has to be held to what the original is held to
                            $newRelative = ltrim(substr(str_replace('\\', '/', $newpath), strlen($filemanager_path)), '/');
                            $carried = \EvolutionCMS\Support\FileManagerAccess::carriedRestrictions(
                                fileManagerAclKey($fileTarget['relative']),
                                fileManagerAclKey($newRelative)
                            );
                            if ($carried === null) {
                                echo fileManagerDenied();
                            } elseif (!fileManagerCopyToNewFile($filemanager_path, $filename, $newpath)) {
                                echo $_lang['files.dynamic.php5'];
                            } else {
                                \EvolutionCMS\Support\FileManagerAccess::replaceRestrictions(fileManagerAclKey($newRelative), $carried);
                                evo()->invokeEvent('OnFileBrowserCopy', $copyEvent);
                            }
                            umask($old_umask);
                        }
                    }
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Copy folder here, beside the original
            if (get_by_key($_REQUEST, 'mode') == 'copyFolder') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $dirTarget = fileManagerResolvePath($filemanager_path, $relative_path . '/' . ($_REQUEST['dirname'] ?? ''));
                    $dirname = $dirTarget['path'] ?? '';
                    $newDirname = str_replace([ '..\\', '../', '\\', '/' ], '', (string) ($_REQUEST['newDirname'] ?? ''));
                    $newdir = dirname($dirname) . '/' . $newDirname;
                    if ($dirTarget === null || !is_dir($dirname) || $dirTarget['relative'] === '' || dirname($dirname) !== $startpath) {
                        echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                    } elseif (!fileManagerIsAccessible($dirTarget['relative'], $userGroups)
                        || fileManagerPathIsProtected($dirname, $protected_path)) {
                        echo fileManagerDenied();
                    } elseif ($newDirname === '' || preg_match('@(\\\\|\/|\:|\;|\,|\*|\?|\"|\<|\>|\||\?)@', $newDirname) !== 0) {
                        echo $_lang['files.dynamic.php3'];
                    } elseif (fileManagerRefuseReservedName($newDirname)
                        || fileManagerPathIsProtected($newdir, $protected_path)) {
                        echo fileManagerDenied();
                    } elseif (!fileManagerIsNewWriteTarget($filemanager_path, $newdir)) {
                        echo '<span class="warning"><b>' . $_lang['files_folder_exists'] . '</b></span><br /><br />';
                    } elseif (($refusal = fileManagerAskBefore('OnBeforeFileBrowserCopy', $copyEvent = [
                        'element'  => 'dir',
                        'oldpath'  => $dirname,
                        'filename' => $newDirname,
                        'newpath'  => dirname($dirname),
                    ])) !== null) {
                        echo $refusal;
                    } else {
                        $sourceKey = fileManagerAclKey($dirTarget['relative']);
                        $targetKey = fileManagerAclKey(ltrim(substr($newdir, strlen($filemanager_path)), '/'));
                        // the copy has to be held to what the original is held to
                        $carried = \EvolutionCMS\Support\FileManagerAccess::carriedRestrictions($sourceKey, $targetKey);
                        if ($carried === null) {
                            echo fileManagerDenied('copy would widen the file groups');
                        } else {
                            $mayRead = fileManagerCopyFolderAccessFilter($filemanager_path, $dirname);
                            $mayCopy = static function ($path, $isDir) use ($mayRead, $filemanager_path) {
                                if (!$mayRead($path)) {
                                    // left out, like in the listing and the ZIP download
                                    fileManagerLogDenied('copyFolder entry', ltrim(substr(str_replace('\\', '/', $path), strlen($filemanager_path)), '/'), 'file group');

                                    return false;
                                }

                                return $isDir || checkExtension($path);
                            };
                            $copiedEntries = [];
                            $skippedEntries = [];
                            if (!fileManagerCopyFolder($filemanager_path, $dirname, $newdir, $protected_path, $mayCopy,
                                $newfolderaccessmode, null, $copiedEntries, $skippedEntries)) {
                                echo '<span class="warning"><b>' . $_lang['files_folder_not_copied'] . '</b></span><br /><br />';
                            } else {
                                \EvolutionCMS\Support\FileManagerAccess::copyFolderRestrictions($sourceKey, $targetKey, $carried, $copiedEntries);
                                evo()->invokeEvent('OnFileBrowserCopy', $copyEvent);
                                // a link is not refused, it is never created: reported apart, and not as a denial
                                $skippedLinks = array_keys(array_filter($skippedEntries, static fn ($reason) => $reason === 'link'));
                                $ruleSkips = array_filter($skippedEntries, static fn ($reason) => !in_array($reason, ['refused', 'unreadable', 'link'], true));
                                if ($ruleSkips !== []) {
                                    fileManagerLogDenied('copyFolder', $dirTarget['relative'], implode(', ', array_slice(array_map(
                                        static fn ($entry, $reason) => $entry . ' (' . $reason . ')',
                                        array_keys($ruleSkips),
                                        $ruleSkips
                                    ), 0, 5)));
                                }
                                echo '<span class="success"><b>' . $_lang['files_folder_copied'] . '</b></span><br /><br />';
                                $otherSkips = count($skippedEntries) - count($skippedLinks);
                                if ($otherSkips > 0) {
                                    echo '<span class="warning"><b>' . e(sprintf($_lang['files_folder_copy_skipped'], $otherSkips)) . '</b></span><br /><br />';
                                }
                                // only links the manager may see: the walk meets a link before its file groups are asked
                                $visibleLinks = [];
                                foreach ($skippedLinks as $linkEntry) {
                                    $linkEntryRelative = $dirTarget['relative'] . '/' . $linkEntry;
                                    if (fileManagerIsAccessible($linkEntryRelative, $userGroups)) {
                                        $visibleLinks[$linkEntry] = null;
                                    }
                                }
                                if ($visibleLinks !== []) {
                                    echo '<span class="warning"><b>' . e($_lang['files_folder_copy_links']) . '</b><br />'
                                        . fileManagerLinkList($filemanager_path, $dirname, $visibleLinks) . '</span><br /><br />';
                                }
                            }
                        }
                    }
                    umask($old_umask);
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Delete a link here: the link itself, never what it leads to
            if (get_by_key($_REQUEST, 'mode') == 'deletelink') {
                if ($token_check) {
                    echo fileManagerDeleteLink($startpath, $relative_path, (string) ($_REQUEST['name'] ?? ''), $userGroups, $protected_path);
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Rename folder here
            if (get_by_key($_REQUEST, 'mode') == 'renameFolder') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $dirTarget = fileManagerResolvePath($filemanager_path, ltrim($_REQUEST['path'] ?? '', '/') . '/' . ($_REQUEST['dirname'] ?? ''));
                    $dirname = $dirTarget['path'] ?? '';
                    if ($dirTarget === null || !is_dir($dirname)) {
                        echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                    } elseif (!fileManagerCanModifyExistingPath($dirTarget['relative'], $userGroups)
                        || fileManagerSharedTypeRootAt($dirname) !== null
                        || fileManagerPathTouchesProtected($dirname, $protected_path)
                        || !is_writable($dirname)) {
                        echo fileManagerDenied();
                    } elseif (($denied = fileManagerCodeRemovalDenied($dirname, $dirTarget['relative'])) !== null) {
                        // renaming takes the code it holds away from where it is
                        echo $denied;
                    } else {
                        $newDirname = str_replace([ '..\\', '../', '\\', '/' ], '', $_REQUEST['newDirname']);
                        // as in the file browser, a listener may refuse or change the name, which is checked after
                        $refusal = fileManagerAskBefore('OnBeforeFileBrowserRename', [
                            'element'  => 'dir',
                            'filepath' => $dirname,
                            'newname'  => &$newDirname,
                        ]);
                        $newDirname = str_replace([ '..\\', '../', '\\', '/' ], '', (string) $newDirname);
                        if ($refusal !== null) {
                            echo $refusal;
                        } elseif ($newDirname === '' || preg_match('@(\\\\|\/|\:|\;|\,|\*|\?|\"|\<|\>|\||\?)@', $newDirname) !== 0) {
                            echo $_lang['files.dynamic.php3'];
                        } elseif (fileManagerRefuseReservedName($newDirname)) {
                            echo fileManagerDenied();
                        } elseif (fileManagerPathIsProtected(dirname($dirname) . '/' . $newDirname, $protected_path)) {
                            echo fileManagerDenied();
                        } elseif (!fileManagerCanRenameTo($filemanager_path, $dirname, dirname($dirname) . '/' . $newDirname)) {
                            // on Linux rename() silently replaces an existing empty folder
                            echo '<span class="warning"><b>' . $_lang['files.dynamic.php6'] . '</b></span><br /><br />';
                        } else if (!rename($dirname, dirname($dirname) . '/' . $newDirname)) {
                            echo '<span class="warning"><b>', $_lang['file_folder_not_created'], '</b></span><br /><br />';
                        } else {
                            // whoever renames it, the groups follow, or everything below turns public
                            \EvolutionCMS\Support\FileManagerAccess::moveRestrictions(
                                fileManagerAclKey(ltrim(substr($dirname, strlen($filemanager_path)), '/')),
                                fileManagerAclKey(ltrim(substr(dirname($dirname) . '/' . $newDirname, strlen($filemanager_path)), '/'))
                            );
                            evo()->invokeEvent('OnFileBrowserRename', [
                                'element'  => 'dir',
                                'filepath' => $dirname,
                                'newname'  => $newDirname,
                            ]);
                        }
                        umask($old_umask);
                    }
                } else {
                    echo $tokenRefusedMessage;
                }
            }
            // Rename file here
            if (get_by_key($_REQUEST, 'mode') == 'renameFile') {
                if ($token_check) {
                    $old_umask = umask(0);
                    $fileTarget = fileManagerResolvePath($filemanager_path, $_REQUEST['path'] ?? '');
                    $filename = $fileTarget['path'] ?? '';
                    if ($fileTarget === null || !is_file($filename)) {
                        echo '<span class="warning"><b>Invalid path.</b></span><br /><br />';
                    } elseif (!fileManagerCanModifyExistingPath($fileTarget['relative'], $userGroups) || !is_writable($filename)) {
                        echo fileManagerDenied();
                    } elseif (($denied = fileManagerCodeRemovalDenied($filename, $fileTarget['relative'])) !== null) {
                        echo $denied;
                    } else {
                        $path = dirname($filename);
                        $newFilename = str_replace([ '..\\', '../', '\\', '/' ], '', $_REQUEST['newFilename']);
                        // as in the file browser, a listener may refuse or change the name, which is checked after
                        $refusal = fileManagerAskBefore('OnBeforeFileBrowserRename', [
                            'element'  => 'file',
                            'filepath' => $path,
                            'filename' => basename($filename),
                            'newname'  => &$newFilename,
                        ]);
                        $newFilename = str_replace([ '..\\', '../', '\\', '/' ], '', (string) $newFilename);
                        if ($refusal !== null) {
                            echo $refusal;
                        } elseif (!checkExtension($newFilename)) {
                            echo '<span class="warning"><b>' . $_lang['files_filetype_notok'] . '</b></span><br /><br />';
                        } elseif (preg_match('@(\\\\|\/|\:|\;|\,|\*|\?|\"|\<|\>|\||\?)@', $newFilename) !== 0) {
                            echo $_lang['files.dynamic.php3'];
                        } elseif (!fileManagerCanRenameTo($filemanager_path, $filename, $path . '/' . $newFilename)) {
                            // renaming onto an existing name would silently replace that file
                            echo $_lang['files.dynamic.php6'];
                        } else {
                            if (!rename($filename, $path . '/' . $newFilename)) {
                                echo $_lang['files.dynamic.php5'];
                            } else {
                                \EvolutionCMS\Support\FileManagerAccess::moveRestrictions(
                                    fileManagerAclKey($fileTarget['relative']),
                                    fileManagerAclKey(ltrim(substr($path . '/' . $newFilename, strlen($filemanager_path)), '/'))
                                );
                                evo()->invokeEvent('OnFileBrowserRename', [
                                    'element'  => 'file',
                                    'filepath' => $path,
                                    'filename' => basename($filename),
                                    'newname'  => $newFilename,
                                ]);
                            }
                            umask($old_umask);
                        }
                    }
                } else {
                    echo $tokenRefusedMessage;
                }
            }
        } // End New Folder - Raymond
        $len = 0;
        if (strlen(EVO_BASE_PATH) < strlen($filemanager_path)) {
            $len--;
        }
        ?>
        <script type="text/javascript" src="media/script/tablesort.js"></script>
        <div class="table-responsive">
            <table id="FilesTable" class="table data">
                <thead>
                <tr>
                    <th class="sortable"><?= $_lang['files_filename'] ?></th>
                    <th class="sortable" style="width: 1%;"><?= $_lang['files_modified'] ?></th>
                    <th class="sortable" style="width: 1%;"><?= $_lang['files_filesize'] ?></th>
                    <th class="sortable" style="width: 1%;" class="text-nowrap"><?= $_lang['files_fileoptions'] ?></th>
                </tr>
                </thead>
                <?php extract(ls($startpath, compact('len', 'editablefiles', 'enablefileunzip', 'inlineviewablefiles', 'uploadablefiles', 'enablefiledownload', 'viewablefiles', 'protected_path', 'excludes', 'filemanager_path', 'base_path', 'showFileGroups', 'fileGroupsMap', 'allDocGroups', 'userGroups')), EXTR_OVERWRITE);
                echo "\n\n\n";
                if ($folders == 0 && $files == 0 && empty($links)) { echo '<tr><td colspan="4"><i class="' . $_style['icon_folder'] . ' FilesDeletedFolder"></i> <span style="color:#888;cursor:default;"> ' . $_lang['files_directory_is_empty'] . ' </span></td></tr>'; }
                ?>
            </table>
        </div>
        <?php if ($currentPathWritable) { ?>
            <form name="fileManagerDeleteMany" action="index.php" method="post" style="display:none">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="31">
                <input type="hidden" name="mode" value="deletemany">
                <input type="hidden" name="path" value="<?= entities($relative_path, evo()->getConfig('modx_charset')) ?>">
                <input type="hidden" name="token" value="<?= $newToken ?>">
                <input type="hidden" name="count" value="">
                <input type="hidden" name="names" value="">
            </form>
        <?php } ?>
        <script src="media/script/range-select.js?v=<?= e(evo()->getVersionData('version')) ?>"></script>
        <script>
            // Shift+click, a held touch or Ctrl+A selects a run of entries; Del or the one trash icon of
            // the run deletes them, each through its own delete action's checks
            (function () {
                var table = document.getElementById('FilesTable');
                var body = table && table.tBodies[0];
                if (!body || !window.evoRangeSelect) {
                    return;
                }
                var form = document.forms.fileManagerDeleteMany;
                var lang = <?= js_json([
                    'delete' => $_lang['files_delete_selected'],
                    'confirm' => $_lang['files_confirm_delete_selected'],
                    'tooMany' => sprintf($_lang['files_selection_too_large'], FILE_MANAGER_SELECTION_LIMIT),
                ]) ?>;
                var limit = <?= (int) FILE_MANAGER_SELECTION_LIMIT ?>;
                var trashIcon = <?= js_json((string) $_style['icon_trash']) ?>;

                function deletable(row) {
                    var icon = row.querySelector('.fm-delete');
                    return !!icon && icon.tagName === 'A';
                }

                function deleteRows(rows) {
                    if (rows.length === 1) {
                        // the same as a click on the row's own trash icon
                        var own = rows[0].querySelector('a.fm-delete');
                        if (own) {
                            own.click();
                        }
                        return;
                    }
                    if (!form || !rows.every(deletable)) {
                        return;
                    }
                    if (rows.length > limit) {
                        alert(lang.tooMany);
                        return;
                    }
                    if (!confirm(lang.confirm.replace(/\\n/g, '\n').replace('%s', String(rows.length)))) {
                        return;
                    }
                    // one field for every name: PHP would silently drop fields past max_input_vars
                    form.elements.names.value = JSON.stringify(rows.map(function (row) {
                        return row.getAttribute('data-name');
                    }));
                    form.elements.count.value = String(rows.length);
                    window.documentDirty = false;
                    form.submit();
                }

                var selection = evoRangeSelect.attach(body, {
                    items: function () {
                        return body.querySelectorAll('tr.fm-entry');
                    },
                    ignore: 'a, button, input, select, textarea, label, td.actions',
                    keyboard: true,
                    onDelete: deleteRows,
                    onChange: function (rows) {
                        var old = body.querySelector('.fm-group-delete');
                        if (old) {
                            old.parentNode.removeChild(old);
                        }
                        var cell = rows.length > 1 ? rows[0].querySelector('td.actions') : null;
                        if (!cell) {
                            return;
                        }
                        // in the place of the top row's own trash icon; the other icons of the run are hidden
                        var enabled = !!form && rows.every(deletable);
                        var icon = document.createElement(enabled ? 'a' : 'span');
                        icon.className = 'fm-group-delete' + (enabled ? '' : ' disabled');
                        if (enabled) {
                            icon.href = 'javascript:;';
                            icon.addEventListener('click', function (e) {
                                e.preventDefault();
                                deleteRows(selection.selected());
                            });
                        }
                        var i = document.createElement('i');
                        i.className = trashIcon;
                        i.title = lang.delete + ' (' + rows.length + ')';
                        icon.appendChild(i);
                        cell.appendChild(icon);
                    }
                });
            })();
        </script>
        <div class="container">
            <?php if ($currentPathWritable && ($folders + $files + (int) ($links ?? 0)) > 0) { ?>
                <p class="text-muted"><small><?= e($_lang['files_select_hint']) ?></small></p>
            <?php } ?>
            <p>
                <?php echo $_lang['files_directories'] . ': <b>' . $folders . '</b> ';
                echo $_lang['files_files'] . ': <b>' . $files . '</b> ';
                echo $_lang['files_data'] . ': <b><span dir="ltr">' . niceSize($filesizes) . '</span></b> ';
                echo $_lang['files_dirwritable'] . ' <b>' . ($currentPathWritable ? $_lang['yes'] : $_lang['no']) . '.</b>';
                if ($showFileGroups) {
                    $effectiveGroupIds = fileManagerEffectiveGroupIds($requested_path, $fileGroupsMap);
                    if (empty($effectiveGroupIds)) {
                        $groupLabel = $_lang['all_file_groups'];
                    } else {
                        $groupNames = $allDocGroups->whereIn('id', $effectiveGroupIds)->pluck('name')->toArray();
                        $groupLabel = implode(', ', $groupNames);
                    }
                    echo '<br>' . $_lang['files_groups'] . ' <b>' . htmlspecialchars($groupLabel, ENT_QUOTES) . '</b>';
                }
                ?>
            </p>
            <?php if (((@ini_get("file_uploads") == true) || get_cfg_var("file_uploads") == 1) && $currentPathWritable) {
                // upload_max_filesize cannot be raised at run time: the smallest of the setting and PHP's limits applies
                $uploadFileLimit = \EvolutionCMS\Support\UploadLimits::fileLimit($upload_maxsize ?? 0);
                $uploadPostLimit = \EvolutionCMS\Support\UploadLimits::postMaxSize(); ?>
                <form name="upload" enctype="multipart/form-data" action="index.php" method="post" onsubmit="fileManagerUpload(this); return false;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?= $uploadFileLimit ?: ($upload_maxsize ?? 5000000) ?>">
                    <input type="hidden" name="a" value="31">
                    <input type="hidden" name="path" value="<?= entities($relative_path, evo()->getConfig('modx_charset')) ?>">
                    <!-- Fix: Add token to upload form -->
                    <input type="hidden" name="token" value="<?= $newToken ?>">
                    <div id="uploadReportSlot"><?php if (isset($information)) { echo $information; } ?></div>
                    <div id="uploader">
                        <input type="file" name="userfile[]" onchange="fileManagerUpload(document.upload);" multiple>
                        <a class="btn btn-secondary" href="javascript:;" onclick="fileManagerUpload(document.upload)"><?= $_lang['files_uploadfile'] ?></a>
                        <span id="uploadProgress" class="text-muted"></span>
                    </div>
                    <?php if ($uploadFileLimit > 0) { ?>
                        <p class="text-muted"><small><?= e(sprintf($_lang['upload_limits_hint'], \EvolutionCMS\Support\UploadLimits::humanSize($uploadFileLimit), $uploadPostLimit > 0 ? \EvolutionCMS\Support\UploadLimits::humanSize($uploadPostLimit) : '-')) ?></small></p>
                    <?php } ?>
                </form>
                <script src="media/script/upload-queue.js?v=<?= e(evo()->getVersionData('version')) ?>"></script>
                <script>
                    // PHP takes at most max_file_uploads files and post_max_size bytes per request and drops the rest
                    // without a word: the files go up in batches it takes whole, one after another, and the report
                    // says what was stored and what was not
                    var fileManagerUploadLimits = {
                        maxFiles: <?= (int) ini_get('max_file_uploads') ?>,
                        postLimit: <?= (int) $uploadPostLimit ?>,
                        fileLimit: <?= (int) $uploadFileLimit ?>
                    };
                    var fileManagerUploadLang = <?= js_json([
                        'summary' => $_lang['files_upload_summary'],
                        'progress' => $_lang['files_upload_progress'],
                        'skipped' => $_lang['files_upload_file_skipped'],
                        'stopped' => $_lang['files_upload_stopped'],
                        'zipHint' => $_lang['files_upload_zip_hint'],
                        'details' => $_lang['files_upload_details'],
                    ]) ?>;
                    var fileManagerUploadReportKey = 'evo-file-manager-upload-report';

                    function fileManagerUploadSize(bytes) {
                        var units = [['GB', 1073741824], ['MB', 1048576], ['KB', 1024]];
                        for (var i = 0; i < units.length; i++) {
                            if (bytes >= units[i][1]) return (Math.round(bytes / units[i][1] * 10) / 10) + ' ' + units[i][0];
                        }
                        return bytes + ' bytes';
                    }

                    function fileManagerUpload(form) {
                        var q = window.evoUploadQueue, lang = fileManagerUploadLang, limits = fileManagerUploadLimits;
                        var input = form.querySelector('input[type=file]');
                        var files = input && input.files ? Array.prototype.slice.call(input.files) : [];
                        if (!files.length || form.dataset.uploading) {
                            return;
                        }
                        var plan = q.plan(files.map(function (f) { return f.size; }), limits.maxFiles, limits.postLimit, limits.fileLimit);
                        var progress = document.getElementById('uploadProgress');
                        var field = function (name) { return form.querySelector('input[name="' + name + '"]').value; };
                        var names = function (indexes) {
                            return indexes.map(function (i) { return '"' + files[i].name + '"'; }).join(', ');
                        };
                        form.dataset.uploading = '1';
                        input.disabled = true;

                        var send = function (batch, token) {
                            var data = new FormData();
                            ['_token', 'MAX_FILE_SIZE', 'a', 'path'].forEach(function (name) { data.append(name, field(name)); });
                            data.append('token', token);
                            data.append('upload_selected', String(batch.length));
                            batch.forEach(function (i) { data.append('userfile[]', files[i], files[i].name); });
                            return fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (response) {
                                if (!response.ok) {
                                    throw new Error('HTTP ' + response.status);
                                }
                                return response.text();
                            }).then(function (html) {
                                var page = new DOMParser().parseFromString(html, 'text/html');
                                var report = page.getElementById('uploadReport');
                                var next = page.querySelector('form[name=upload] input[name=token]');
                                if (!report) {
                                    var warning = page.querySelector('.warning');
                                    throw new Error(warning ? warning.textContent.trim() : 'no upload report in the answer');
                                }
                                // the batch's own summary line gives way to the one for all files
                                report.querySelectorAll('.upload-summary').forEach(function (line) { line.remove(); });
                                return {
                                    report: report.innerHTML,
                                    uploaded: parseInt(report.dataset.uploaded, 10) || 0,
                                    token: next ? next.value : ''
                                };
                            });
                        };

                        q.run(plan.batches, field('token'), send, function (index, count) {
                            var first = plan.batches.slice(0, index).reduce(function (n, b) { return n + b.length; }, 0);
                            progress.textContent = q.format(lang.progress, [first + 1, first + plan.batches[index].length, files.length]);
                        }).then(function (result) {
                            var line = function (text) { return '<p>' + q.escapeHtml(text) + '</p>'; };
                            var complete = result.uploaded === files.length;
                            var problems = '', failed = '', stored = '';
                            plan.skipped.forEach(function (i) {
                                var limit = limits.fileLimit > 0 && files[i].size > limits.fileLimit ? limits.fileLimit : limits.postLimit;
                                problems += line(q.format(lang.skipped, [files[i].name, fileManagerUploadSize(files[i].size), fileManagerUploadSize(limit)]));
                            });
                            if (result.notSent.length) {
                                // a ZIP helps with many files, not with one file over the limit
                                problems += line(q.format(lang.stopped, [result.reason, result.notSent.length, names(result.notSent)])) + line(lang.zipHint);
                            }
                            // the server's own blocks: what it refused comes first, what it stored is folded away
                            result.reports.forEach(function (report) {
                                var box = document.createElement('div');
                                box.innerHTML = report;
                                box.querySelectorAll('.upload-dropped, .upload-file.upload-failed').forEach(function (el) { failed += el.outerHTML; });
                                box.querySelectorAll('.upload-file.upload-ok').forEach(function (el) { stored += el.outerHTML; });
                            });
                            var html = '<div id="uploadReport" class="alert ' + (complete ? 'alert-success' : 'alert-warning') + '">'
                                + '<p><b>' + q.escapeHtml(q.format(lang.summary, [result.uploaded, files.length])) + '</b></p>'
                                + problems + failed
                                + (stored ? '<details><summary>' + q.escapeHtml(lang.details) + '</summary>' + stored + '</details>' : '')
                                + '</div>';
                            // the page reloads to list the new files; the report waits for it
                            try {
                                sessionStorage.setItem(fileManagerUploadReportKey, JSON.stringify({ path: field('path'), html: html }));
                            } catch (e) {
                            }
                            location.href = 'index.php?a=31&mode=drill&path=' + encodeURIComponent(field('path'));
                        });
                    }

                    (function () {
                        var saved = null;
                        try {
                            saved = JSON.parse(sessionStorage.getItem(fileManagerUploadReportKey) || 'null');
                            sessionStorage.removeItem(fileManagerUploadReportKey);
                        } catch (e) {
                        }
                        if (saved && saved.path === document.upload.querySelector('input[name="path"]').value) {
                            // at the top, where the other file manager actions report, not below the whole list
                            var top = document.querySelector('#ManageFiles > .container.breadcrumbs');
                            (top || document.getElementById('uploadReportSlot')).insertAdjacentHTML('afterbegin', saved.html);
                        }
                    })();
                </script>
            <?php } else {
                echo "<p>" . $_lang['files_upload_inhibited_msg'] . "</p>";
            }
            $directoryZipExists = fileManagerDirectoryZipExists($directoryZipPaths);
            $directoryZipPathParam = urlencode($relative_path);
            if ($directoryZipExists) { ?>
                <p>
                    <a class="btn btn-secondary disabled" href="javascript:;" aria-disabled="true">
                        <i class="<?= $_style['icon_download'] ?>"></i><span><?= $_lang['files_download_zip'] ?></span>
                    </a>
                    <a class="btn btn-danger" href="index.php?a=31&mode=deletezip&path=<?= $directoryZipPathParam ?>&token=<?= $newToken ?>">
                        <i class="<?= $_style['icon_trash'] ?>"></i><span><?= $_lang['files_delete_zip'] ?></span>
                    </a>
                </p>
            <?php } elseif (!$directoryZipBlocked) { ?>
                <p>
                    <a class="btn btn-secondary" onclick="dontShowWorker = true;" href="index.php?a=31&mode=downloadzip&path=<?= $directoryZipPathParam ?>&token=<?= $newToken ?>">
                        <i class="<?= $_style['icon_download'] ?>"></i><span><?= $_lang['files_download_zip'] ?></span>
                    </a>
                </p>
            <?php } ?>
            <div id="imageviewer"></div>
        </div>
    </div>
<?php if (in_array(get_by_key($_REQUEST, 'mode'), ['groups', 'savegroups'])) { ?>
    <div class="section" id="file_groups_section">
        <div class="navbar navbar-editor"><?= $_lang['access_permissions'] ?>: <?= htmlspecialchars($requested_path ?: '/', ENT_QUOTES) ?></div>
        <?php
        if ($showFileGroups) {
            // Load groups for this specific path, by the key the rows are stored under
            $groupsTarget = fileManagerResolvePath($filemanager_path, $requested_path);
            if ($groupsTarget === null) {
                evo()->webAlertAndQuit('Invalid path.');
            }
            $groupsTargetPath = $groupsTarget['relative'];
            $groupsKey = fileManagerAclKey($groupsTargetPath);
            if ($groupsKey === null) {
                evo()->webAlertAndQuit('Invalid path.');
            }
            if (!fileManagerIsAccessible($groupsTargetPath, $userGroups)) {
                fileManagerLogDenied();
                evo()->webAlertAndQuit($_lang["files_access_denied"]);
            }
            $existingFileGroups = \EvolutionCMS\Models\FileGroup::query()->where('file', $groupsKey)->get();
            $directGroupIds = $existingFileGroups->pluck('document_group')->map(static fn ($groupId) => (int)$groupId)->all();
            $effectiveGroupIds = fileManagerEffectiveGroupIds($groupsTargetPath);
            $effectiveGroupNames = empty($effectiveGroupIds)
                ? [$_lang['all_file_groups']]
                : $allDocGroups->whereIn('id', $effectiveGroupIds)->pluck('name')->toArray();
            $directGroupNames = empty($directGroupIds)
                ? [$_lang['all_file_groups']]
                : $allDocGroups->whereIn('id', $directGroupIds)->pluck('name')->toArray();
            $canManageAllGroups = evo()->hasPermission('manage_groups');
            $canEditPathAcl = $canManageAllGroups || empty(array_diff($directGroupIds, $userGroups));
            $groupsarray = [];
            foreach ($existingFileGroups as $efg) {
                $groupsarray[] = $efg->document_group . ',' . $efg->id;
            }
            // Retain POST state on re-display after failed save
            if (isset($_POST['docgroups'])) {
                $groupsarray = array_merge($groupsarray, $_POST['docgroups']);
            }
            $notPublic = !empty($groupsarray);

            // Build permissions list
            $permissions = [];
            $inputAttributes = [
                'type' => 'checkbox',
                'class' => 'checkbox',
                'name' => 'docgroups[]',
                'onclick' => 'makeFilesPublic(false);',
            ];
            foreach ($allDocGroups as $group) {
                $row = $group->toArray();
                $existingEntry = $existingFileGroups->where('document_group', $row['id'])->first();
                $linkId = $existingEntry ? $existingEntry->id : 'new';
                $inputValue = $row['id'] . ',' . $linkId;
                $inputId = 'fgroup-' . $row['id'];
                $checked = in_array($row['id'] . ',' . $linkId, $groupsarray)
                    || in_array($row['id'] . ',new', $groupsarray);
                $inputAttributes['id'] = $inputId;
                $inputAttributes['value'] = $inputValue;
                if ($checked) { $inputAttributes['checked'] = 'checked'; } else { unset($inputAttributes['checked']); }
                $disabled = !(in_array($row['id'], $userGroups) || evo()->hasPermission('manage_groups'));
                if ($disabled) { $inputAttributes['disabled'] = 'disabled'; } else { unset($inputAttributes['disabled']); }
                $inputString = [];
                foreach ($inputAttributes as $k => $v) $inputString[] = $k . '="' . $v . '"';
                $permissions[] = '<li><input ' . implode(' ', $inputString) . ' /><label for="' . $inputId . '">' . htmlspecialchars($row['name'], ENT_QUOTES) . '</label></li>';
            }
            if (!empty($permissions) && $canManageAllGroups) {
                array_unshift($permissions, '<li><input type="checkbox" class="checkbox" name="chkallfiles" id="fgroupall"' . (empty($notPublic) ? ' checked="checked"' : '') . ' onclick="makeFilesPublic(true);" /><label for="fgroupall" class="warning">' . $_lang['all_file_groups'] . '</label></li>');
            }
            ?>
            <form action="index.php" method="post" name="fileGroupsForm">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="31">
                <input type="hidden" name="mode" value="savegroups">
                <input type="hidden" name="groupspath" value="<?= htmlspecialchars($groupsTargetPath, ENT_QUOTES) ?>">
                <input type="hidden" name="path" value="<?= htmlspecialchars($requested_path, ENT_QUOTES) ?>">
                <input type="hidden" name="token" value="<?= $newToken ?>">
                <script type="text/javascript">
                /* <![CDATA[ */
                function makeFilesPublic(b) {
                    var notPublic = false;
                    var f = document.forms['fileGroupsForm'];
                    var chkpub = f['chkallfiles'];
                    var chks = f['docgroups[]'];
                    if (!chks && chkpub) { chkpub.checked = true; return false; }
                    else if (!b && chkpub) {
                        if (!chks.length) notPublic = chks.checked;
                        else for (var i = 0; i < chks.length; i++) if (chks[i].checked) notPublic = true;
                        chkpub.checked = !notPublic;
                    } else {
                        if (!chks.length) chks.checked = b ? false : chks.checked;
                        else for (var i = 0; i < chks.length; i++) if (b) chks[i].checked = false;
                        chkpub.checked = true;
                    }
                }
                /* ]]> */
                </script>
                <div class="container">
                <p><?= is_dir($fullpath) ? $_lang['access_permissions_dir_message'] : $_lang['access_permissions_file_message'] ?></p>
                <p><strong>Effective access:</strong> <?= htmlspecialchars(implode(', ', $effectiveGroupNames), ENT_QUOTES) ?></p>
                <p><strong>Direct groups:</strong> <?= htmlspecialchars(implode(', ', $directGroupNames), ENT_QUOTES) ?></p>
                <?php if (!$canEditPathAcl) { ?>
                <p><em><?= $_lang['files_access_denied'] ?></em></p>
                <?php } elseif (!empty($permissions)) { ?>
                <ul><?= implode("\n", $permissions) ?></ul>
                <?php } else { ?>
                <p><em><?= $_lang['access_permissions_off'] ?></em></p>
                <?php } ?>
                </div>
            </form>
            <?php
        }
        ?>
    </div>
<?php } ?>
<?php if (get_by_key($_REQUEST, 'mode') == "edit" || get_by_key($_REQUEST, 'mode') == "view") { ?>
    <div class="section" id="file_editfile">
        <div class="navbar navbar-editor"><?= $_REQUEST['mode'] == "edit" ? $_lang['files_editfile'] : $_lang['files_viewfile'] ?></div>
        <?php
        $requested_path = ltrim($_REQUEST['path'] ?? '', '/');
        $viewTarget = fileManagerResolvePath($filemanager_path, $requested_path);
        $filename = $viewTarget['path'] ?? '';
        if ($viewTarget === null || !is_file($filename)) {
            evo()->webAlertAndQuit("Invalid path.");
        }
        if (!fileManagerIsAccessible($viewTarget['relative'], $userGroups)) {
            fileManagerLogDenied();
            evo()->webAlertAndQuit($_lang["files_access_denied"]);
        }
        $buffer = file_get_contents($filename);
        // Log the change
        logFileChange('view', $filename);
        if ($buffer === false) {
            evo()->webAlertAndQuit("Error opening file for reading.");
        }
        ?>
        <form action="index.php" method="post" name="editFile">
            <?= csrf_field() ?>
            <input type="hidden" name="a" value="31" />
            <input type="hidden" name="mode" value="save" />
            <input type="hidden" name="path" value="<?= entities($requested_path, evo()->getConfig('modx_charset')) ?>" />
            <input type="hidden" name="token" value="<?= $newToken ?>" />
            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr>
                    <td>
                        <textarea dir="ltr" name="content" id="content" class="phptextarea"><?= htmlentities($buffer, ENT_COMPAT, ManagerTheme::getCharset()) ?></textarea>
                    </td>
                </tr>
            </table>
        </form>
    </div>
    <?php
    $pathinfo = pathinfo($filename);
    switch ($pathinfo['extension']) {
        case "css":
            $contentType = "text/css";
            break;
        case "js":
            $contentType = "text/javascript";
            break;
        case "json":
            $contentType = "application/json";
            break;
        case "php":
            $contentType = "application/x-httpd-php";
            break;
        default:
            $contentType = 'htmlmixed';
    };
    $evtOut = evo()->invokeEvent('OnRichTextEditorInit', [
        'editor' => 'Codemirror',
        'elements' => ['content'],
        'contentType' => $contentType,
        'readOnly' => $_REQUEST['mode'] !== 'edit'
    ]);
    if (is_array($evtOut)) {
        echo implode('', $evtOut);
    }
}
