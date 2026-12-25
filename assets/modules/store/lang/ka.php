<?php
/**
 * Evolution CMS ka.php language file
 *
 * @author Evolution CMS Team
 * @version 3.5.x
 * @date 2026-10-29 20:30:13
 *
 * @language Georgian
 * @package Evolution CMS
 * @subpackage assets
 * Please commit your language changes here: https://github.com/evolution-cms/evolution
 */

/*List pack */
$_Lang['version'] = "ვერსია";
$_Lang['suthor'] = "ავტორი";
$_Lang['date'] = "გამოშვებულია";
$_Lang['downloads'] = "ატვირთულია";
$_Lang['more'] = "მეტი";
$_Lang['install'] = "დაყენება";
$_Lang['reinstall'] = "ხელახლა დაყენება";
$_Lang['update'] = "განახლება";
$_Lang['installed'] = "დაყენებულია";
$_Lang['installed2'] = "დაყენებულია";
$_Lang['exit'] = "გასვლა";
$_Lang['alert_overwrite'] = "ამ დამატების დაყენება არსებულებს გადაწერს. გსურთ გაგრძელება?";

/*Main*/
$_Lang['store_name'] = "პაკეტების მართვა";
$_Lang['category'] = "კატეგორიები";

/*Login form*/
$_Lang['enter_in_own_repository'] = "თქვენს რეპოზიტორიაში შესვლა";
$_Lang['password'] = "პაროლი";
$_Lang['enter'] = "&nbsp;&nbsp; &nbsp; &nbsp; &nbsp; შესვლა &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;";
$_Lang['email'] = "ელფოსტა";
$_Lang['register'] = "რეგისტრაცია";
$_Lang['own_repository'] = "ჩემი რეპოზიტორია";
$_Lang['login_errors'] = "არასწორი ელფოსტა ან პაროლი";

/* & Tpl filters */
$_Lang['s1_1_reated_on'] = "შექმნილია";
$_Lang['s1_2_name'] = "სათაური";
$_Lang['s1_3_position'] = "პოზიცია";
$_Lang['s1_4_published'] = "განახლება";
$_Lang['s2_1_up'] = "კლებადობით";
$_Lang['s2_2_down'] = "ზრდადობით";
$_Lang['search'] = "ძიება კატეგორიაში: ";
$_Lang['check_updates'] = "განახლებების შემოწმება";
$_Lang['check_updates_title'] = "მოძებნეთ Evolution CMS-ისა და დამატებების ახალი ვერსიები ახლავე, ყოველდღიური შემოწმების მოლოდინის გარეშე";
$_Lang['check_updates_done'] = "განახლებების ინფორმაცია განახლდა: პაკეტების სიაში ნაჩვენებია უახლესი ვერსიები. სისტემის ვერსიისა და მოძველებული დამატებების სანახავად გახსენით სამართავი დაფა:";
$_Lang['check_updates_dashboard'] = "სამართავი დაფა";
$_Lang['check_updates_partial'] = "განახლებების ინფორმაცია განახლდა, მაგრამ პაკეტების კატალოგის მიღება ან შენახვა ვერ მოხერხდა: ქვემოთ მოცემული სია შეიძლება მოძველებული იყოს. სისტემის ვერსიისა და მოძველებული დამატებების სანახავად გახსენით სამართავი დაფა:";
$_Lang['check_updates_failed'] = "განახლებების შემოწმება ვერ მოხერხდა. სცადეთ მოგვიანებით.";
$_Lang['sort_by'] = "დალაგება:";
$_Lang['sort_default'] = "ნაგულისხმევი";
$_Lang['sort_title_asc'] = "სახელი ↑";
$_Lang['sort_title_desc'] = "სახელი ↓";
$_Lang['sort_downloads_asc'] = "დაყენებები ↑";
$_Lang['sort_downloads_desc'] = "დაყენებები ↓";
$_Lang['console_category'] = "პაკეტები";
$_Lang['console_install_title'] = "კონსოლიდან დაყენება";
$_Lang['console_install_intro'] = "ამ პაკეტის დაყენება შესაძლებელია ხელით კონსოლიდან ან ავტომატურად დამგეგმავის მეშვეობით.";
$_Lang['console_install_manual_label'] = "ხელით დაყენება";
$_Lang['console_install_auto_label'] = "ავტომატური დაყენება";
$_Lang['console_install_auto_ready'] = "დამგეგმავი უკვე მუშაობს. შეგიძლიათ ეს პაკეტი ავტომატური დაყენების რიგში ჩააყენოთ.";
$_Lang['console_install_auto_disabled'] = "ავტომატური დაყენება ამჟამად მიუწვდომელია. ჯერ გაუშვით დამგეგმავი.";
$_Lang['console_install_auto_permission'] = "ავტომატური დაყენება სისტემური ამოცანების მართვის უფლებას მოითხოვს.";
$_Lang['console_install_scheduler_intro'] = "ავტომატური დაყენების ჩასართავად გაუშვით დამგეგმავი შესაბამის გარემოში:";
$_Lang['console_install_scheduler_local'] = "ლოკალური";
$_Lang['console_install_scheduler_server'] = "სერვერი";
$_Lang['console_install_scheduler_command_local'] = "php artisan schedule:work";
$_Lang['console_install_scheduler_command_server'] = "* * * * * cd {core_path} && php artisan schedule:run >/dev/null 2>&1";
$_Lang['console_install_auto_warning'] = "დამგეგმავი ან შემსრულებელი ამჟამად სრულად გამართულად არ მუშაობს. დაყენების რიგში ჩაყენება კვლავ შეგიძლიათ, თუმცა აკონტროლეთ მიმდინარეობა.";
$_Lang['console_install_step_open_core'] = "1. გადადით ამ პროექტის core საქაღალდეში:";
$_Lang['console_install_step_run_artisan'] = "2. გაუშვით artisan ბრძანება:";
$_Lang['console_install_command_label'] = "ბრძანება";
$_Lang['console_install_note'] = "ამჟამად Store აქ მხოლოდ ბრძანებას აჩვენებს. დაყენება კონსოლში სრულდება, რათა მოდულიდან არაფერი შეიცვალოს შეუმჩნევლად.";
$_Lang['console_install_source_label'] = "წყარო";
$_Lang['source_label_legacy'] = "ძველი";
$_Lang['source_label_console'] = "";
$_Lang['popup_version'] = "ვერსია";
$_Lang['popup_updated'] = "განახლებულია";
$_Lang['popup_author'] = "ავტორი";
$_Lang['popup_downloads'] = "ჩამოტვირთვები";
$_Lang['popup_source'] = "წყარო";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "რეპოზიტორიის გახსნა";
$_Lang['popup_loading'] = "იტვირთება...";
$_Lang['popup_readme_missing'] = "ამ პაკეტისთვის README.md ჯერ ვერ მოიძებნა.";
$_Lang['popup_copy_command'] = "ბრძანების კოპირება";
$_Lang['popup_copied'] = "დაკოპირებულია";
$_Lang['system_task_queue_install'] = "დაყენების რიგში ჩაყენება";
$_Lang['system_task_modal_warning'] = "გაფრთხილება";
$_Lang['system_task_modal_status'] = "სტატუსი";
$_Lang['system_task_modal_step'] = "ნაბიჯი";
$_Lang['system_task_modal_progress'] = "მიმდინარეობა";
$_Lang['system_task_modal_elapsed'] = "გასული დრო";
$_Lang['system_task_modal_logs'] = "ჟურნალები";
$_Lang['system_task_modal_close'] = "დახურვა";
$_Lang['system_task_modal_queue_error'] = "ამ სისტემური ამოცანის რიგში ჩაყენება ვერ მოხერხდა.";
$_Lang['system_task_modal_blocked_by_task'] = "ამ მოქმედებას ამჟამად სხვა ამოცანა ბლოკავს.";
$_Lang['system_task_modal_blocked_task'] = "დამბლოკავი ამოცანა";
$_Lang['system_task_modal_open_blocking'] = "დამბლოკავი ამოცანის გახსნა";
$_Lang['system_task_modal_skip_queued'] = "რიგში მყოფი ამოცანის გამოტოვება";
$_Lang['system_task_modal_uninstall_note'] = "ამჟამად ეს მხოლოდ Composer-იდან შლის პაკეტს. პაკეტის მიერ შექმნილი არტეფაქტები ჯერ ავტომატურად არ იშლება.";
$_Lang['system_task_modal_cancel_queued'] = "რიგში მყოფი ამოცანის გაუქმება";
$_Lang['system_task_remedy_title'] = "პაკეტი არ დაყენდა. შეგიძლიათ დაუშვათ ის, რაც მას სჭირდება:";
$_Lang['system_task_remedy_replace'] = "{package} პაკეტის წაშლა: მისი დაყენება ახალ პაკეტთან ერთად შეუძლებელია. მისი პარამეტრები და მონაცემები დარჩება.";
$_Lang['system_task_remedy_all_dependencies'] = "დაყენებული პაკეტების შეცვლა, რომელთა ვერსიები ჩაკეტილია (--with-all-dependencies). მათ შორის შეიძლება იყოს თავად Evolution CMS სისტემის პაკეტებიც.";
$_Lang['system_task_remedy_changes'] = "თავად პაკეტის გარდა, Composer შეცვლის:";
$_Lang['system_task_remedy_allow'] = "დაშვება და დაყენება";
$_Lang['system_task_modal_stale_local'] = "ეს ამოცანა რიგში ერთ წუთზე მეტია ელოდება და, როგორც ჩანს, დამგეგმავი არ მუშაობს. ხელახლა გაუშვით php artisan schedule:work ან გააუქმეთ რიგში მყოფი ეს ამოცანა.";
$_Lang['system_task_modal_stale_server'] = "ეს ამოცანა რიგში ერთ წუთზე მეტია ელოდება და, როგორც ჩანს, cron ან დამგეგმავი არ მუშაობს. განაახლეთ cron schedule:run ან გააუქმეთ რიგში მყოფი ეს ამოცანა.";
$_Lang['console_uninstall_intro'] = "ამ კონსოლის პაკეტის წაშლა ამჟამად მხოლოდ Composer-იდან შლის პაკეტს. პაკეტის მიერ შექმნილი არტეფაქტები ადგილზე რჩება.";
$_Lang['console_uninstall_scheduler_intro'] = "ავტომატური წაშლის ჩასართავად გაუშვით დამგეგმავი შესაბამის გარემოში:";
$_Lang['console_uninstall_confirm'] = "წაიშალოს ეს კონსოლის პაკეტი Composer-იდან?";
$_Lang['delete'] = "წაშლა";
$_Lang['delete_preview_title'] = "პაკეტის წაშლა";
$_Lang['delete_preview_intro'] = "აირჩიეთ, რა უნდა წაიშალოს ამ პაკეტის ფაილებიდან და მართვის პანელის ჩანაწერებიდან.";
$_Lang['delete_preview_files_label'] = "ფაილები";
$_Lang['delete_preview_components_label'] = "კომპონენტები";
$_Lang['delete_preview_confirm'] = "არჩეულის წაშლა";
$_Lang['delete_preview_cancel'] = "გაუქმება";
$_Lang['delete_preview_loading'] = "წაშლის წინასწარი გადახედვის მომზადება...";
$_Lang['delete_preview_empty'] = "ამ პაკეტიდან წასაშლელი არაფერი მოიძებნა.";
$_Lang['delete_preview_success'] = "ძველი პაკეტი წაიშალა.";
$_Lang['delete_preview_error'] = "ამ პაკეტის წაშლა ვერ მოხერხდა.";
$_Lang['legacy_delete_error'] = "წაშლის წინასწარი გადახედვის შექმნა ვერ მოხერხდა.";
$_Lang['legacy_delete_download_error'] = "წაშლის წინასწარი გადახედვისთვის ამ პაკეტის არქივის ჩამოტვირთვა ვერ მოხერხდა.";
$_Lang['legacy_delete_archive_error'] = "პაკეტის არქივის შემოწმება ვერ მოხერხდა.";
$_Lang['legacy_delete_manifest_missing'] = "წაშლის წინასწარ გადახედვას ვადა გაუვიდა. გთხოვთ, ხელახლა გახსნათ.";
$_Lang['legacy_delete_success'] = "ძველი პაკეტი წაიშალა.";
$_Lang['dev_badge'] = "DEV";
$_Lang['dev_package_warning'] = "დეველოპერული პაკეტი: გამოშვება ჯერ არ არის, საწარმოო გარემოში გამოყენება რეკომენდებული არ არის.";

/* Installation by file-upload */
$_Lang['install_file'] = "ფაილით ინსტალაცია";
$_Lang['choose_file_msg'] = "აირჩიეთ ფაილი ასატვირთად და დასაინსტალირებლად";
$_Lang['install_file_btn'] = "ინსტალაცია";
$_Lang['install_file_success'] = "ინსტალაცია წარმატებით დასრულდა";
$_Lang['install_file_artifact_queued'] = 'Composer-ის პაკეტი %1$s %2$s ინსტალაციის რიგშია, როგორც სისტემური ამოცანა #%3$s. დამგეგმავი მას ატვირთული არქივიდან დააინსტალირებს.';
$_Lang['install_file_artifact_no_version'] = 'არქივი შეიცავს Composer-ის პაკეტს %1$s, მაგრამ ვერსია მითითებული არ არის. დაამატეთ "version" მის composer.json-ში ან მიუთითეთ ვერსია ფაილის სახელში, მაგალითად %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer-ის პაკეტის %1$s რიგში დამატება ვერ მოხერხდა: %2$s';
$_Lang['install_file_artifact_invalid'] = 'არქივი Composer-ის პაკეტს ჰგავს, მაგრამ %1$s არ არის მართებული JSON პაკეტის "name" ველით. არაფერი დაინსტალირებულა.';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank">რისთვის არის საჭირო რეპოზიტორია</a></li>
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank">როგორ დავამატოთ პაკეტი რეპოზიტორიაში</a></li>
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank">როგორ შევქმნათ საინსტალაციო პაკეტი</a></li>';

?>
