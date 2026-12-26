<?php
/**
 * Evolution CMS hy.php language file
 *
 * @author Evolution CMS Team
 * @version 3.5.x
 * @date 2026-10-29 20:30:13
 *
 * @language Armenian
 * @package Evolution CMS
 * @subpackage assets
 * Please commit your language changes here: https://github.com/evolution-cms/evolution
 */

/*Փաթեթների ցանկ */
$_Lang['version'] = "Տարբերակ";
$_Lang['suthor'] = "հեղինակ";
$_Lang['date'] = "Թողարկված";
$_Lang['downloads'] = "Վերբեռնված";
$_Lang['more'] = "Ավելին";
$_Lang['install'] = "Տեղադրել";
$_Lang['reinstall'] = "Վերատեղադրել";
$_Lang['update'] = "Թարմացնել";
$_Lang['installed'] = "տեղադրված";
$_Lang['installed2'] = "Տեղադրված";
$_Lang['exit'] = "Ելք";
$_Lang['alert_overwrite'] = "Այս հավելումը տեղադրելիս առկա հավելումները կվերագրվեն։ Շարունակե՞լ։";

/*Հիմնական*/
$_Lang['store_name'] = "Փաթեթների կառավարում";
$_Lang['category'] = "Կատեգորիաներ";

/*Մուտքի ձև*/
$_Lang['enter_in_own_repository'] = "Մուտք գործել ձեր պահոց";
$_Lang['password'] = "Գաղտնաբառ";
$_Lang['enter'] = "&nbsp;&nbsp; &nbsp; &nbsp; &nbsp; Մուտք &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;";
$_Lang['email'] = "Էլ. փոստ";
$_Lang['register'] = "Գրանցվել հիմա";
$_Lang['own_repository'] = "Իմ պահոցը";
$_Lang['login_errors'] = "Սխալ էլ. փոստ կամ գաղտնաբառ";

/* & Ձևանմուշի զտիչներ */
$_Lang['s1_1_reated_on'] = "Ստեղծված";
$_Lang['s1_2_name'] = "Վերնագիր";
$_Lang['s1_3_position'] = "Դիրք";
$_Lang['s1_4_published'] = "Թարմացնել";
$_Lang['s2_1_up'] = "Նվազման կարգով";
$_Lang['s2_2_down'] = "Աճման կարգով";
$_Lang['search'] = "Որոնել կատեգորիայում՝ ";
$_Lang['check_updates'] = "Ստուգել թարմացումները";
$_Lang['check_updates_title'] = "Փնտրել Evolution CMS-ի և հավելումների նոր տարբերակները հիմա՝ առանց սպասելու ամենօրյա ստուգմանը";
$_Lang['check_updates_done'] = "Թարմացումների տեղեկությունը թարմացվել է։ Փաթեթների ցանկում ցուցադրված են ամենանոր տարբերակները։ Բացեք կառավարման վահանակը՝ համակարգի տարբերակը և հնացած հավելումները տեսնելու համար:";
$_Lang['check_updates_dashboard'] = "Կառավարման վահանակ";
$_Lang['check_updates_partial'] = "Թարմացումների տեղեկությունը թարմացվել է, սակայն չհաջողվեց ստանալ կամ պահպանել փաթեթների կատալոգը։ Ստորև բերված ցանկը կարող է հնացած լինել։ Բացեք կառավարման վահանակը՝ համակարգի տարբերակը և հնացած հավելումները տեսնելու համար:";
$_Lang['check_updates_failed'] = "Չհաջողվեց ստուգել թարմացումները։ Փորձեք ավելի ուշ։";
$_Lang['sort_by'] = "Դասավորել ըստ՝";
$_Lang['sort_default'] = "Լռելյայն";
$_Lang['sort_title_asc'] = "Անուն ↑";
$_Lang['sort_title_desc'] = "Անուն ↓";
$_Lang['sort_downloads_asc'] = "Տեղադրումներ ↑";
$_Lang['sort_downloads_desc'] = "Տեղադրումներ ↓";
$_Lang['console_category'] = "Փաթեթներ";
$_Lang['console_install_title'] = "Տեղադրել վահանակի միջոցով";
$_Lang['console_install_intro'] = "Այս փաթեթը կարելի է տեղադրել ձեռքով՝ վահանակի միջոցով, կամ ինքնաշխատ՝ պլանավորիչի միջոցով։";
$_Lang['console_install_manual_label'] = "Ձեռքով տեղադրում";
$_Lang['console_install_auto_label'] = "Ինքնաշխատ տեղադրում";
$_Lang['console_install_auto_ready'] = "Պլանավորիչն արդեն աշխատում է։ Կարող եք այս փաթեթը հերթագրել ինքնաշխատ տեղադրման համար։";
$_Lang['console_install_auto_disabled'] = "Ինքնաշխատ տեղադրումն այժմ հասանելի չէ։ Նախ գործարկեք պլանավորիչը։";
$_Lang['console_install_auto_permission'] = "Ինքնաշխատ տեղադրումը պահանջում է համակարգային առաջադրանքները կառավարելու թույլտվություն։";
$_Lang['console_install_scheduler_intro'] = "Ինքնաշխատ տեղադրումը միացնելու համար գործարկեք պլանավորիչը համապատասխան միջավայրում՝";
$_Lang['console_install_scheduler_local'] = "Տեղային";
$_Lang['console_install_scheduler_server'] = "Սերվեր";
$_Lang['console_install_scheduler_command_local'] = "php artisan schedule:work";
$_Lang['console_install_scheduler_command_server'] = "* * * * * cd {core_path} && php artisan schedule:run >/dev/null 2>&1";
$_Lang['console_install_auto_warning'] = "Պլանավորիչը կամ մշակիչն այժմ լիարժեք չեն գործում։ Կարող եք հերթագրել տեղադրումը, բայց հետևեք ընթացքին։";
$_Lang['console_install_step_open_core'] = "1. Անցեք այս նախագծի core պանակ՝";
$_Lang['console_install_step_run_artisan'] = "2. Գործարկեք artisan հրամանը՝";
$_Lang['console_install_command_label'] = "Հրաման";
$_Lang['console_install_note'] = "Առայժմ Store-ն այստեղ միայն ցուցադրում է հրամանը։ Տեղադրումը կատարվում է վահանակի միջոցով, որպեսզի մոդուլից որևէ բան աննկատ չփոխվի։";
$_Lang['console_install_source_label'] = "Աղբյուր";
$_Lang['source_label_legacy'] = "Հին";
$_Lang['source_label_console'] = "";
$_Lang['popup_version'] = "Տարբերակ";
$_Lang['popup_updated'] = "Թարմացված";
$_Lang['popup_author'] = "Հեղինակ";
$_Lang['popup_downloads'] = "Ներբեռնումներ";
$_Lang['popup_source'] = "Աղբյուր";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "Բացել պահոցը";
$_Lang['popup_loading'] = "Բեռնվում է...";
$_Lang['popup_readme_missing'] = "Այս փաթեթի README.md ֆայլը դեռ չի գտնվել։";
$_Lang['popup_copy_command'] = "Պատճենել հրամանը";
$_Lang['popup_copied'] = "Պատճենված է";
$_Lang['system_task_queue_install'] = "Հերթագրել տեղադրումը";
$_Lang['system_task_modal_warning'] = "Զգուշացում";
$_Lang['system_task_modal_status'] = "Վիճակ";
$_Lang['system_task_modal_step'] = "Քայլ";
$_Lang['system_task_modal_progress'] = "Առաջընթաց";
$_Lang['system_task_modal_elapsed'] = "Անցած ժամանակ";
$_Lang['system_task_modal_logs'] = "Գրանցամատյաններ";
$_Lang['system_task_modal_close'] = "Փակել";
$_Lang['system_task_modal_queue_error'] = "Չհաջողվեց հերթագրել այս համակարգային առաջադրանքը։";
$_Lang['system_task_modal_blocked_by_task'] = "Այլ առաջադրանք այժմ արգելափակում է այս գործողությունը։";
$_Lang['system_task_modal_blocked_task'] = "Արգելափակող առաջադրանք";
$_Lang['system_task_modal_open_blocking'] = "Բացել արգելափակող առաջադրանքը";
$_Lang['system_task_modal_skip_queued'] = "Բաց թողնել հերթագրված առաջադրանքը";
$_Lang['system_task_modal_uninstall_note'] = "Առայժմ սա միայն հեռացնում է փաթեթը Composer-ից։ Փաթեթի ստեղծած բաղադրիչները դեռ ինքնաշխատ չեն մաքրվում։";
$_Lang['system_task_modal_cancel_queued'] = "Չեղարկել հերթագրված առաջադրանքը";
$_Lang['system_task_remedy_title'] = "Փաթեթը չտեղադրվեց։ Կարող եք թույլատրել այն, ինչ նրան անհրաժեշտ է:";
$_Lang['system_task_remedy_replace'] = "Հեռացնել {package} փաթեթը. այն հնարավոր չէ տեղադրել նոր փաթեթի հետ միասին։ Դրա կարգավորումներն ու տվյալները կմնան։";
$_Lang['system_task_remedy_all_dependencies'] = "Փոխել տեղադրված փաթեթները, որոնց տարբերակները կողպված են (--with-all-dependencies)։ Դրանց թվում կարող են լինել նաև հենց Evolution CMS համակարգի փաթեթները։";
$_Lang['system_task_remedy_changes'] = "Բացի բուն փաթեթից, Composer-ը կփոխի:";
$_Lang['system_task_remedy_allow'] = "Թույլատրել և տեղադրել";
$_Lang['system_task_modal_stale_local'] = "Այս առաջադրանքը հերթագրված է ավելի քան մեկ րոպե, և պլանավորիչը կարծես չի աշխատում։ Կրկին գործարկեք php artisan schedule:work կամ չեղարկեք այս հերթագրված առաջադրանքը։";
$_Lang['system_task_modal_stale_server'] = "Այս առաջադրանքը հերթագրված է ավելի քան մեկ րոպե, և cron-ը կամ պլանավորիչը կարծես չի աշխատում։ Վերսկսեք cron schedule:run-ը կամ չեղարկեք այս հերթագրված առաջադրանքը։";
$_Lang['console_uninstall_intro'] = "Վահանակային այս փաթեթի հեռացումն առայժմ միայն հեռացնում է փաթեթը Composer-ից։ Փաթեթի ստեղծած բաղադրիչները մնում են տեղում։";
$_Lang['console_uninstall_scheduler_intro'] = "Ինքնաշխատ հեռացումը միացնելու համար գործարկեք պլանավորիչը համապատասխան միջավայրում՝";
$_Lang['console_uninstall_confirm'] = "Հեռացնե՞լ վահանակային այս փաթեթը Composer-ից։";
$_Lang['delete'] = "Ջնջել";
$_Lang['delete_preview_title'] = "Ջնջել փաթեթը";
$_Lang['delete_preview_intro'] = "Ընտրեք, թե այս փաթեթի որ ֆայլերն ու կառավարման վահանակի գրառումները պետք է հեռացվեն։";
$_Lang['delete_preview_files_label'] = "Ֆայլեր";
$_Lang['delete_preview_components_label'] = "Բաղադրիչներ";
$_Lang['delete_preview_confirm'] = "Ջնջել ընտրվածը";
$_Lang['delete_preview_cancel'] = "Չեղարկել";
$_Lang['delete_preview_loading'] = "Պատրաստվում է ջնջման նախադիտումը...";
$_Lang['delete_preview_empty'] = "Այս փաթեթից ջնջման ենթակա ոչինչ չի գտնվել։";
$_Lang['delete_preview_success'] = "Հնացած փաթեթը ջնջվել է։";
$_Lang['delete_preview_error'] = "Հնարավոր չէ ջնջել այս փաթեթը։";
$_Lang['legacy_delete_error'] = "Հնարավոր չէ պատրաստել ջնջման նախադիտումը։";
$_Lang['legacy_delete_download_error'] = "Հնարավոր չէ ներբեռնել այս փաթեթի արխիվը՝ ջնջման նախադիտման համար։";
$_Lang['legacy_delete_archive_error'] = "Հնարավոր չէ ուսումնասիրել փաթեթի արխիվը։";
$_Lang['legacy_delete_manifest_missing'] = "Ջնջման նախադիտման ժամկետը լրացել է։ Խնդրում ենք կրկին բացել այն։";
$_Lang['legacy_delete_success'] = "Հնացած փաթեթը ջնջվել է։";
$_Lang['dev_badge'] = "ՄՇԱԿՄԱՆ";
$_Lang['dev_package_warning'] = "Մշակման փուլում գտնվող փաթեթ․ թողարկում դեռ չկա, խորհուրդ չի տրվում գործնական օգտագործման համար։";

/* Installation by file-upload */
$_Lang['install_file'] = "Տեղադրել ֆայլից";
$_Lang['choose_file_msg'] = "Ընտրեք ֆայլ՝ վերբեռնելու և տեղադրելու համար";
$_Lang['install_file_btn'] = "Տեղադրել";
$_Lang['install_file_success'] = "Տեղադրումը հաջողվեց";
$_Lang['install_file_artifact_queued'] = 'Composer-ի %1$s %2$s փաթեթը հերթագրված է տեղադրման համար՝ որպես #%3$s համակարգային առաջադրանք։ Ժամանակացույցը այն տեղադրում է վերբեռնված արխիվից։';
$_Lang['install_file_artifact_no_version'] = 'Արխիվը պարունակում է Composer-ի %1$s փաթեթը, բայց տարբերակը նշված չէ։ Ավելացրեք "version" դրա composer.json-ում կամ նշեք տարբերակը ֆայլի անվան մեջ, օրինակ՝ %2$s-1.0.0.zip։';
$_Lang['install_file_artifact_failed'] = 'Չհաջողվեց հերթագրել Composer-ի %1$s փաթեթը․ %2$s';
$_Lang['install_file_artifact_invalid'] = 'Արխիվը կարծես Composer-ի փաթեթ է, բայց %1$s-ը վավեր JSON չէ՝ փաթեթի "name" դաշտով։ Ոչինչ չի տեղադրվել։';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank">Ինչի համար է անհրաժեշտ պահոցը</a></li>
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank">Ինչպես փաթեթ ավելացնել պահոցում</a></li>
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank">Ինչպես ստեղծել տեղադրման փաթեթ</a></li>';

?>
