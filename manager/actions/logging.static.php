<?php
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die("<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.");
}
if (!EvolutionCMS()->hasPermission('logs')) {
    EvolutionCMS()->webAlertAndQuit($_lang["error_no_privileges"]);
}

$logs = \EvolutionCMS\Models\ManagerLog::query()->select('internalKey', 'username', 'action', 'itemid', 'itemname')->distinct()->get()->toArray();

// A filter the request does not carry is null: compared loosely, null matched the blank item id and
// item name options, so those were preselected and the search showed only entries without an item.
$logFilter = static function (string $key): ?string {
    $value = get_by_key($_REQUEST, $key, null, 'is_scalar');

    return $value === null ? null : (string)$value;
};

?>
    <h1>
        <i class="<?= $_style['icon_user_secret'] ?>"></i><?= $_lang['mgrlog_view'] ?>
    </h1>

    <div class="tab-page">
        <div class="container container-body">
            <div class="element-edit-message-tab alert alert-warning"><?= $_lang["mgrlog_query_msg"] ?></div>

            <form name="logging" method="post" action="index.php" class="form-group">
                <?= csrf_field() ?>
                <input type="hidden" name="a" value="13">
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_user"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <select name="searchuser" class="form-control">
                            <option value="0"><?= $_lang["mgrlog_anyall"] ?></option>
                            <?php
                            // get all users currently in the log
                            $logs_user = record_sort(array_unique_multi($logs, 'internalKey'), 'username');
                            foreach ($logs_user as $row) {
                                $selectedtext = (string)$row['internalKey'] === $logFilter('searchuser') ? ' selected="selected"' : '';
                                echo "\t\t" . '<option value="' . (int)$row['internalKey'] . '"' . $selectedtext . '>' . entities((string)$row['username'], EvolutionCMS()->getConfig('modx_charset')) . "</option>\n";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_action"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <select name="action" class="form-control">
                            <option value="0"><?= $_lang["mgrlog_anyall"] ?></option>
                            <?php
                            // get all available actions in the log
                            $logs_actions = record_sort(array_unique_multi($logs, 'action'), 'action');
                            foreach ($logs_actions as $row) {
                                $action = EvolutionCMS\Legacy\LogHandler::getAction($row['action']);
                                if ($action == 'Idle') {
                                    continue;
                                }
                                $selectedtext = (string)$row['action'] === $logFilter('action') ? ' selected="selected"' : '';
                                echo "\t\t" . '<option value="' . $row['action'] . '"' . $selectedtext . '>' . $row['action'] . ' - ' . $action . "</option>\n";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_itemid"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <select name="itemid" class="form-control">
                            <option value="0"><?= $_lang["mgrlog_anyall"] ?></option>
                            <?php
                            // get all itemid currently in logging
                            $logs_items = record_sort(array_unique_multi($logs, 'itemid'), 'itemid');
                            foreach ($logs_items as $row) {
                                $selectedtext = (string)$row['itemid'] === $logFilter('itemid') ? ' selected="selected"' : '';
                                echo "\t\t" . '<option value="' . entities((string)$row['itemid'], EvolutionCMS()->getConfig('modx_charset')) . '"' . $selectedtext . '>' . entities((string)$row['itemid'], EvolutionCMS()->getConfig('modx_charset')) . "</option>\n";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_itemname"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <select name="itemname" class="form-control">
                            <option value="0"><?= $_lang["mgrlog_anyall"] ?></option>
                            <?php
                            // get all itemname currently in logging
                            $logs_names = record_sort(array_unique_multi($logs, 'itemname'), 'itemname');
                            foreach ($logs_names as $row) {
                                $selectedtext = (string)$row['itemname'] === $logFilter('itemname') ? ' selected="selected"' : '';
                                echo "\t\t" . '<option value="' . entities((string)$row['itemname'], EvolutionCMS()->getConfig('modx_charset')) . '"' . $selectedtext . '>' . entities((string)$row['itemname'], EvolutionCMS()->getConfig('modx_charset')) . "</option>\n";
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_msg"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <input type="text" name="message" class="form-control"
                               value="<?= entities((string)get_by_key($_REQUEST, 'message', '', 'is_scalar'), EvolutionCMS()->getConfig('modx_charset')) ?>"/>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_datefr"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <div class="input-group">
                            <input type="text" id="datefrom" name="datefrom" class="form-control unstyled DatePicker"
                                   value="<?= entities((string)get_by_key($_REQUEST, 'datefrom', '', 'is_scalar'), EvolutionCMS()->getConfig('modx_charset')) ?>"/>
                            <i onClick="document.logging.datefrom.value=''; return true;"
                               class="clearDate <?php echo $_style["icon_calendar_close"] ?>"
                               title="<?php echo $_lang['remove_date']; ?>"></i>
                        </div>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_dateto"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <div class="input-group">
                            <input type="text" id="dateto" name="dateto" class="form-control unstyled DatePicker"
                                   value="<?= entities((string)get_by_key($_REQUEST, 'dateto', '', 'is_scalar'), EvolutionCMS()->getConfig('modx_charset')) ?>"/>
                            <i onClick="document.logging.dateto.value=''; return true;"
                               class="clearDate <?php echo $_style["icon_calendar_close"] ?>"
                               title="<?php echo $_lang['remove_date']; ?>"></i>
                        </div>
                    </div>
                </div>
                <div class="row form-row">
                    <div class="col-sm-4 col-md-3 col-lg-2"><b><?= $_lang["mgrlog_results"] ?></b></div>
                    <div class="col-sm-8 col-md-5 col-lg-4">
                        <input type="text" name="nrresults" class="form-control"
                               value="<?= (int)(is_numeric(get_by_key($_REQUEST, 'nrresults')) ? $_REQUEST['nrresults'] : EvolutionCMS()->getConfig('number_of_logs')) ?>"/>
                    </div>
                </div>

                <a class="btn btn-success" href="javascript:;"
                   onclick="documentDirty=false;document.logging.log_submit.click();"><i
                            class="<?= $_style["icon_search"] ?>"></i> <?= $_lang['search'] ?></a>
                <a class="btn btn-secondary" href="index.php?a=2" onclick="documentDirty=false;"><i
                            class="<?= $_style["icon_cancel"] ?>"></i> <?= $_lang['cancel'] ?></a>

                <input type="submit" name="log_submit" value="<?= $_lang["mgrlog_searchlogs"] ?>"
                       style="display:none;"/>
            </form>

        </div>
    </div>

    <div class="navbar">
        <?= $_lang["mgrlog_qresults"] ?>
    </div>

    <div class="tab-page">
    <div class="container container-body">

<?php
if (isset($_REQUEST['log_submit'])) {
    $logs = \EvolutionCMS\Models\ManagerLog::query()->orderBy('timestamp', 'DESC')->orderBy('id', 'DESC');
    // get the selections the user made.
    // '0' is "Any/All"; a blank item id or item name is a value of its own
    if (!in_array($logFilter('searchuser'), [null, '', '0'], true)) {
        $logs = $logs->where('internalKey', (int)$logFilter('searchuser'));
    }
    if (!in_array($logFilter('action'), [null, '', '0'], true)) {
        $logs = $logs->where('action', (int)$logFilter('action'));
    }
    if (!in_array($logFilter('itemid'), [null, '0'], true)) {
        $logs = $logs->where('itemid', $logFilter('itemid'));
    }
    if (!in_array($logFilter('itemname'), [null, '0'], true)) {
        $logs = $logs->where('itemname', $logFilter('itemname'));
    }
    $message = (string)get_by_key($_REQUEST, 'message', '', 'is_scalar');
    if ($message !== '') {
        $logs = $logs->where('message', 'LIKE', '%' . $message . '%');
    }
    // date stuff
    $datefrom = (string)get_by_key($_REQUEST, 'datefrom', '', 'is_scalar');
    if ($datefrom !== '') {
        $logs = $logs->where('timestamp', '>', EvolutionCMS()->toTimeStamp($datefrom));
    }
    $dateto = (string)get_by_key($_REQUEST, 'dateto', '', 'is_scalar');
    if ($dateto !== '') {
        $logs = $logs->where('timestamp', '<', EvolutionCMS()->toTimeStamp($dateto));
    }

    $int_cur_position = max(0, (int)get_by_key($_REQUEST, 'int_cur_position', 0, 'is_numeric'));

    // Number of result to display on the page, will be in the LIMIT of the sql query also
    $int_num_result = (int)get_by_key($_REQUEST, 'nrresults', 0, 'is_numeric');
    if ($int_num_result < 1) {
        $int_num_result = max(1, (int)EvolutionCMS()->getConfig('number_of_logs'));
    }

    // Paginate urldecodes this before escaping it into href="", so '%' is encoded once more to
    // keep filter values that contain '&' or '=' intact.
    $extargv = '&' . str_replace('%', '%25', http_build_query([
        'a' => 13,
        'searchuser' => $logFilter('searchuser') ?? '0',
        'action' => $logFilter('action') ?? '0',
        'itemid' => $logFilter('itemid') ?? '0',
        'itemname' => $logFilter('itemname') ?? '0',
        'message' => (string)get_by_key($_REQUEST, 'message', '', 'is_scalar'),
        'dateto' => (string)get_by_key($_REQUEST, 'dateto', '', 'is_scalar'),
        'datefrom' => (string)get_by_key($_REQUEST, 'datefrom', '', 'is_scalar'),
        'nrresults' => (int)$int_num_result,
        'log_submit' => (string)get_by_key($_REQUEST, 'log_submit', '', 'is_scalar'),
    ], '', '&', PHP_QUERY_RFC3986));

    // build the sql
    $limit = $num_rows = $logs->count();

    $rs = $logs->skip($int_cur_position)->take($int_num_result)->get();

if ($limit < 1) {
    echo '<p>' . $_lang["mgrlog_emptysrch"] . '</p>';
} else {
    // The lexicon links to "empty the log" (a=55), which changes state and so needs the token.
    $emptyLogLink = '~<a href=(["\'])index\.php\?a=55\1>(.*?)</a>~s';
    if (EvolutionCMS()->hasPermission('settings')) {
        $sortinst = preg_replace($emptyLogLink, '<a href="index.php?a=55&amp;_token=' . e(csrf_token()) . '">$2</a>', $_lang["mgrlog_sortinst"]);
    } else {
        $sortinst = preg_replace($emptyLogLink, '$2', $_lang["mgrlog_sortinst"]);
    }
    echo '<p>' . $sortinst . '</p>';

    // New instance of the Paging class, you can modify the color and the width of the html table
    $p = new EvolutionCMS\Support\Paginate($num_rows, $int_cur_position, $int_num_result, $extargv);

    // Load up the 2 array in order to display result
    $array_paging = $p->getPagingArray();
    $array_row_paging = $p->getPagingRowArray();

    // Display the result as you like...
    print "<p>" . $_lang["paging_showing"] . " " . $array_paging['lower'];
    print " " . $_lang["paging_to"] . " " . $array_paging['upper'];
    print " (" . $array_paging['total'] . " " . $_lang["paging_total"] . ")<br />";
    $pagingItem = static function (string $link, string $label): string {
        return $link !== ''
            ? '<span class="mr-2">' . $link . $label . '</a></span>'
            : '<span class="mr-2 text-muted">' . $label . '</span>';
    };
    $paging = $pagingItem($array_paging['first_link'], $_lang["paging_first"]);
    $paging .= $pagingItem($array_paging['previous_link'], $_lang["paging_prev"]);
    foreach ($p->getPageWindow() as $page) {
        $paging .= '<span class="mr-2">' . preg_replace('/(&nbsp;)+$/', '', $array_row_paging[$page]) . '</span>';
    }
    $paging .= $pagingItem($array_paging['next_link'], $_lang["paging_next"]);
    $paging .= $pagingItem($array_paging['last_link'], $_lang["paging_last"]);
    // The above exemple print somethings like:
    // Results 1 to 20 of 597  <<< 1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20 21 22 23 24 25 26 27 28 29 30 >>>
    // Of course you can now play with array_row_paging in order to print
    // only the results you would like...
    ?>

    <script type="text/javascript" src="media/script/tablesort.js"></script>

    <div class="pagination flex-wrap">
        <?= $paging ?>
    </div>

    <div class="row">
        <div class="table-responsive">
            <table class="table data">
                <thead>
                <tr>
                    <th class="sortable" width="1%"><?= $_lang["mgrlog_username"] ?></th>
                    <th class="sortable"><?= $_lang["mgrlog_action"] ?></th>
                    <th class="sortable sortable-numeric" width="1%"><?= $_lang["mgrlog_itemid"] ?></th>
                    <th class="sortable"><?= $_lang["mgrlog_itemname"] ?></th>
                    <th class="sortable" width="1%"><?= $_lang["mgrlog_time"] ?></th>
                    <th class="sortable" width="1%">IP</th>
                    <th class="sortable" width="1%">USER_AGENT</th>
                </tr>
                </thead>
                <tbody>
                <?php
                // grab the entire log file...
                $logentries = [];
                $i = 0;
                foreach ($rs->toArray() as $logentry) {
                    $itemname = entities((string)$logentry['itemname'], EvolutionCMS()->getConfig('modx_charset'));
                    if (!preg_match("/^[0-9]+$/", (string)$logentry['itemid'])) {
                        $item = '<div class="text-center">-</div>';
                    } elseif ($logentry['action'] == 3 || $logentry['action'] == 27 || $logentry['action'] == 5) {
                        $item = '<a href="index.php?a=3&amp;id=' . (int)$logentry['itemid'] . '">' . $itemname . '</a>';
                    } else {
                        $item = $itemname;
                    }
                    //index.php?a=13&searchuser=' . $logentry['internalKey'] . '&action=' . $logentry['action'] . '&itemname=' . $logentry['itemname'] . '&log_submit=true'
                    $user_drill = 'index.php?a=13&searchuser=' . $logentry['internalKey'] . '&itemname=0&log_submit=true';
                    ?>
                    <tr>
                        <td><?= '<a href="' . $user_drill . '">' . entities($logentry['username'], EvolutionCMS()->getConfig('modx_charset')) . '</a>' ?></td>
                        <td class="text-nowrap"><?= '[' . (int)$logentry['action'] . '] ' . entities($logentry['message'], EvolutionCMS()->getConfig('modx_charset')) ?></td>
                        <td class="text-xs-right"><?= entities((string)$logentry['itemid'], EvolutionCMS()->getConfig('modx_charset')) ?></td>
                        <td><?= $item ?></td>
                        <td class="text-nowrap"><?= EvolutionCMS()->toDateFormat($logentry['timestamp'] + EvolutionCMS()->getConfig('server_offset_time')) ?></td>
                        <td class="text-nowrap"><?= entities($logentry['ip'], EvolutionCMS()->getConfig('modx_charset')) ?></td>
                        <td class="text-nowrap"><?= entities($logentry['useragent'], EvolutionCMS()->getConfig('modx_charset')) ?></td>
                    </tr>
                    <?php
                    $i++;
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="pagination flex-wrap">
        <?= $paging ?>
    </div>
<?php
}
?>
    </div>
    </div>
    <?php
    // HACK: prevent multiple "Viewing logging" entries after a search has taken place.
    // @see index.php @ 915
    global $action;
    $action = 1;
} else {
    echo $_lang["mgrlog_noquery"];
}
