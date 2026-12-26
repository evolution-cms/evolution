<?php
/*List pack */
$_Lang['version'] = "バージョン";
$_Lang['suthor'] = "作者";
$_Lang['date'] = "イシュー";
$_Lang['downloads'] = "アップロード";
$_Lang['install'] = "インストール";
$_Lang['reinstall'] = "再インストール";
$_Lang['update'] = "アップデート";
$_Lang['installed'] = "確立済み";
$_Lang['installed2'] = "インストール";
$_Lang['exit'] = "終了";
$_Lang['alert_overwrite'] = "すでに存在するアドオンを上書きします。続けますか？";

/*Main*/
$_Lang['store_name'] = "Package Management";
$_Lang['category'] = "カテゴリ";

/*Login form*/
$_Lang['enter_in_own_repository'] = "リポジトリにログイン";
$_Lang['password'] = "パスワード";
$_Lang['enter'] = "&nbsp;&nbsp; &nbsp; &nbsp; &nbsp; ログイン &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;";
$_Lang['email'] = "メールアドレス";
$_Lang['register'] = "サインアップ";
$_Lang['own_repository'] = "リポジトリ";
$_Lang['login_errors'] = "メールアドレスかパスワードが間違っています";

/* & Tpl filters */
$_Lang['s1_1_reated_on'] = "作成";
$_Lang['s1_2_name'] = "タイトル";
$_Lang['s1_3_position'] = "位置";
$_Lang['s1_4_published'] = "アップデート";
$_Lang['s2_1_up'] = "降順";
$_Lang['s2_2_down'] = "昇順";
$_Lang['search'] = "カテゴリ内を検索: ";
$_Lang['check_updates'] = "更新を確認";
$_Lang['check_updates_title'] = "毎日のチェックを待たずに、Evolution CMS とアドオンの新しいバージョンを今すぐ確認します";
$_Lang['check_updates_done'] = "更新情報を再取得しました。パッケージ一覧に最新バージョンが表示されています。システムのバージョンと古いアドオンはダッシュボードで確認できます:";
$_Lang['check_updates_dashboard'] = "ダッシュボード";
$_Lang['check_updates_partial'] = "更新情報を再取得しましたが、パッケージカタログを取得または保存できませんでした。下の一覧は古い可能性があります。システムのバージョンと古いアドオンはダッシュボードで確認できます:";
$_Lang['check_updates_failed'] = "更新を確認できませんでした。しばらくしてから再度お試しください。";
$_Lang['more'] = "詳細";
$_Lang['sort_by'] = "並び替え:";
$_Lang['sort_default'] = "デフォルト";
$_Lang['sort_title_asc'] = "名前 ↑";
$_Lang['sort_title_desc'] = "名前 ↓";
$_Lang['sort_downloads_asc'] = "インストール ↑";
$_Lang['sort_downloads_desc'] = "インストール ↓";
$_Lang['console_category'] = "Packages";
$_Lang['console_install_title'] = "コンソールでインストール";
$_Lang['console_install_intro'] = "このパッケージは、コンソールから手動で、またはスケジューラーで自動的にインストールできます。";
$_Lang['console_install_manual_label'] = '手動でインストール';
$_Lang['console_install_auto_label'] = '自動でインストール';
$_Lang['console_install_auto_ready'] = 'スケジューラーは既に動いています。このパッケージを自動インストールの待ちに追加できます。';
$_Lang['console_install_auto_disabled'] = '現在は自動インストールを利用できません。先にスケジューラーを起動してください。';
$_Lang['console_install_auto_permission'] = '自動インストールには、システムタスクを管理する権限が必要です。';
$_Lang['console_install_scheduler_intro'] = '自動インストールを有効にするには、環境に合わせてスケジューラーを起動してください:';
$_Lang['console_install_scheduler_local'] = 'ローカル';
$_Lang['console_install_scheduler_server'] = 'サーバー';
$_Lang['console_install_scheduler_command_local'] = 'php artisan schedule:work';
$_Lang['console_install_scheduler_command_server'] = '* * * * * cd {core_path} && php artisan schedule:run >/dev/null 2>&1';
$_Lang['console_install_auto_warning'] = 'スケジューラーまたはワーカーが正常に動いていないようです。インストールを待ちに追加することはできますが、進捗を確認してください。';
$_Lang['console_install_step_open_core'] = "1. このプロジェクトの core ディレクトリへ移動:";
$_Lang['console_install_step_run_artisan'] = "2. artisan コマンドを実行:";
$_Lang['console_install_command_label'] = "コマンド";
$_Lang['console_install_note'] = "今のところ Store はここでコマンドだけを表示します。モジュールが黙って何かを変更しないよう、インストールはコンソールフローのままです。";
$_Lang['console_install_source_label'] = "ソース";
$_Lang['source_label_legacy'] = "Legacy";
$_Lang['source_label_console'] = "";
$_Lang['popup_version'] = "バージョン";
$_Lang['popup_updated'] = "更新日";
$_Lang['popup_author'] = "作者";
$_Lang['popup_downloads'] = "ダウンロード";
$_Lang['popup_source'] = "ソース";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "リポジトリを開く";
$_Lang['popup_loading'] = "読み込み中...";
$_Lang['popup_readme_missing'] = "このパッケージの README.md はまだ見つかっていません。";
$_Lang['popup_copy_command'] = "コマンドをコピー";
$_Lang['popup_copied'] = "コピーしました";
$_Lang['system_task_queue_install'] = 'インストールを待ちに追加';
$_Lang['system_task_modal_warning'] = '警告';
$_Lang['system_task_modal_status'] = '状態';
$_Lang['system_task_modal_step'] = 'ステップ';
$_Lang['system_task_modal_progress'] = '進捗';
$_Lang['system_task_modal_elapsed'] = '経過時間';
$_Lang['system_task_modal_logs'] = 'ログ';
$_Lang['system_task_modal_close'] = '閉じる';
$_Lang['system_task_modal_queue_error'] = 'このシステムタスクを待ちに追加できませんでした。';
$_Lang['system_task_modal_blocked_by_task'] = '別のタスクがこの操作を妨げています。';
$_Lang['system_task_modal_blocked_task'] = '妨げているタスク';
$_Lang['system_task_modal_open_blocking'] = '妨げているタスクを開く';
$_Lang['system_task_modal_skip_queued'] = '待ちのタスクをスキップ';
$_Lang['system_task_modal_uninstall_note'] = '現在は Composer からパッケージを削除するだけです。パッケージが作成したものは、まだ自動では削除されません。';
$_Lang['system_task_modal_cancel_queued'] = '待ちのタスクを取り消す';
$_Lang['system_task_remedy_title'] = 'パッケージはインストールされませんでした。必要な変更を許可できます:';
$_Lang['system_task_remedy_replace'] = '{package} を削除する: 新しいパッケージと同時にはインストールできません。設定とデータは残ります。';
$_Lang['system_task_remedy_all_dependencies'] = 'バージョンが固定されているインストール済みパッケージを変更する (--with-all-dependencies)。Evolution CMS 本体のパッケージが含まれることもあります。';
$_Lang['system_task_remedy_changes'] = 'このパッケージのほかに、Composer は次を変更します:';
$_Lang['system_task_remedy_allow'] = '許可してインストール';
$_Lang['system_task_modal_stale_local'] = 'このタスクは1分以上待ちのままで、スケジューラーが動いていないようです。php artisan schedule:work をもう一度起動するか、この待ちのタスクを取り消してください。';
$_Lang['system_task_modal_stale_server'] = 'このタスクは1分以上待ちのままで、cron またはスケジューラーが動いていないようです。cron の schedule:run を再開するか、この待ちのタスクを取り消してください。';
$_Lang['console_uninstall_intro'] = 'このコンソールパッケージの削除では、今のところ Composer からパッケージを削除するだけです。パッケージが作成したものはそのまま残ります。';
$_Lang['console_uninstall_scheduler_intro'] = '自動で削除するには、環境に合わせてスケジューラーを起動してください:';
$_Lang['console_uninstall_confirm'] = 'このコンソールパッケージを Composer から削除しますか？';
$_Lang['delete'] = '削除';
$_Lang['delete_preview_title'] = 'パッケージを削除';
$_Lang['delete_preview_intro'] = 'このパッケージについて、ファイルと管理画面の登録から削除するものを選んでください。';
$_Lang['delete_preview_files_label'] = 'ファイル';
$_Lang['delete_preview_components_label'] = 'エレメント';
$_Lang['delete_preview_confirm'] = '選択したものを削除';
$_Lang['delete_preview_cancel'] = 'キャンセル';
$_Lang['delete_preview_loading'] = '削除の確認画面を準備しています...';
$_Lang['delete_preview_empty'] = 'このパッケージのもので、削除できるものは見つかりませんでした。';
$_Lang['delete_preview_success'] = '従来形式のパッケージを削除しました。';
$_Lang['delete_preview_error'] = 'このパッケージを削除できませんでした。';
$_Lang['legacy_delete_error'] = '削除の確認画面を作成できませんでした。';
$_Lang['legacy_delete_download_error'] = '削除の確認のため、パッケージのアーカイブをダウンロードできませんでした。';
$_Lang['legacy_delete_archive_error'] = 'パッケージのアーカイブの中身を確認できませんでした。';
$_Lang['legacy_delete_manifest_missing'] = '削除の確認画面の有効期限が切れました。もう一度開いてください。';
$_Lang['legacy_delete_success'] = '従来形式のパッケージを削除しました。';
$_Lang['dev_badge'] = "DEV";
$_Lang['dev_package_warning'] = "開発版パッケージ: まだリリースがなく、本番利用は推奨されません。";

/* Installation by file-upload */
$_Lang['install_file'] = "ファイルからインストール";
$_Lang['choose_file_msg'] = "アップロードとインストールのために";
$_Lang['install_file_btn'] = "インストール";
$_Lang['install_file_success'] = "インストールに成功";
$_Lang['install_file_artifact_queued'] = 'Composer パッケージ %1$s %2$s をシステムタスク #%3$s としてインストール待ちに追加しました。スケジューラーがアップロードされたアーカイブからインストールします。';
$_Lang['install_file_artifact_no_version'] = 'アーカイブには Composer パッケージ %1$s が含まれていますが、バージョンがありません。composer.json に "version" を追加するか、ファイル名にバージョンを入れてください（例: %2$s-1.0.0.zip）。';
$_Lang['install_file_artifact_failed'] = 'Composer パッケージ %1$s をキューに追加できませんでした: %2$s';
$_Lang['install_file_artifact_invalid'] = 'アーカイブは Composer パッケージのようですが、%1$s はパッケージ名 "name" を含む有効な JSON ではありません。何もインストールされていません。';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank" style="font-size:x-small;">あなたのリポジトリが必要な理由</a></li>
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank" style="font-size:x-small;">リポジトリにパッケージを追加するには</a></li>
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank" style="font-size:x-small;">インストール向けのパッケージを作成するには</a></li>';

?>
