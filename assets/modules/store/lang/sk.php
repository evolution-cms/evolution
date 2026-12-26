<?php
/*List pack */
$_Lang['version'] = "Verzia";
$_Lang['date'] = "Vydané";
$_Lang['downloads'] = "Stiahnuté";
$_Lang['install'] = "Inštalovať";
$_Lang['reinstall'] = "Preinštalovať";
$_Lang['update'] = "Aktualizovať";
$_Lang['installed'] = "Nainštalované";
$_Lang['installed2'] = "Nainštalované";
$_Lang['exit'] = "Ukončiť";
$_Lang['alert_overwrite'] = "Inštalácia tohto doplnku prepíše existujúce súbory. Pokračovať?";

/*Main*/
$_Lang['store_name'] = "Správa balíkov";
$_Lang['category'] = "Kategórie";

/*Login form*/
$_Lang['enter_in_own_repository'] = "Prihlásiť sa do vlastného repozitára";
$_Lang['password'] = "Heslo";
$_Lang['enter'] = "Prihlásiť sa";
$_Lang['email'] = "Email";
$_Lang['register'] = "Zaregistrovať sa";
$_Lang['own_repository'] = "Môj repozitár";
$_Lang['login_errors'] = "Nesprávny Email alebo heslo";

/* &tpl filters */
$_Lang['s1_1_reated_on'] = "Dátum vytvorenia";
$_Lang['s1_2_name'] = "Názvu";
$_Lang['s1_3_position'] = "Pozície";
$_Lang['s1_4_published'] = "Publikované";
$_Lang['s2_1_up'] = "Zostupne";
$_Lang['s2_2_down'] = "Vzostupne";
$_Lang['search'] = "Hľadať v kategórii: ";
$_Lang['check_updates'] = "Skontrolovať aktualizácie";
$_Lang['check_updates_title'] = "Vyhľadať nové verzie Evolution CMS a doplnkov hneď, bez čakania na dennú kontrolu";
$_Lang['check_updates_done'] = "Informácie o aktualizáciách boli obnovené: zoznam balíkov zobrazuje najnovšie verzie. Otvorte úvodnú stránku, kde uvidíte verziu systému a zastarané doplnky:";
$_Lang['check_updates_dashboard'] = "Domov";
$_Lang['check_updates_partial'] = "Informácie o aktualizáciách boli obnovené, ale katalóg balíkov sa nepodarilo stiahnuť ani uložiť: zoznam nižšie môže byť zastaraný. Otvorte úvodnú stránku, kde uvidíte verziu systému a zastarané doplnky:";
$_Lang['check_updates_failed'] = "Aktualizácie sa nepodarilo skontrolovať. Skúste to neskôr.";
$_Lang['more'] = "Viac";
$_Lang['sort_by'] = "Zoradiť:";
$_Lang['sort_default'] = "Predvolené";
$_Lang['sort_title_asc'] = "Názov ↑";
$_Lang['sort_title_desc'] = "Názov ↓";
$_Lang['sort_downloads_asc'] = "Inštalácie ↑";
$_Lang['sort_downloads_desc'] = "Inštalácie ↓";
$_Lang['console_category'] = "Packages";
$_Lang['console_install_title'] = "Inštalácia cez konzolu";
$_Lang['console_install_intro'] = "Tento balík používa nový Laravel/composer flow pre extras.";
$_Lang['console_install_step_open_core'] = "1. Prejdite do priečinka core tohto projektu:";
$_Lang['console_install_step_run_artisan'] = "2. Spustite artisan príkaz:";
$_Lang['console_install_command_label'] = "Príkaz";
$_Lang['console_install_note'] = "Store zatiaľ príkaz iba zobrazuje. Samotná inštalácia zostáva konzolovým flow, aby modul nič potichu nemenil.";
$_Lang['console_install_source_label'] = "Zdroj";
$_Lang['system_task_remedy_title'] = "Balík nebol nainštalovaný. Môžete povoliť, čo potrebuje:";
$_Lang['system_task_remedy_replace'] = "Odstrániť {package}: nedá sa nainštalovať spolu s novým balíkom. Jeho nastavenia a dáta zostanú zachované.";
$_Lang['system_task_remedy_all_dependencies'] = "Zmeniť nainštalované balíky s uzamknutými verziami (--with-all-dependencies). Môže ísť aj o balíky samotného Evolution CMS.";
$_Lang['system_task_remedy_changes'] = "Okrem samotného balíka by Composer zmenil:";
$_Lang['system_task_remedy_allow'] = "Povoliť a nainštalovať";
$_Lang['source_label_legacy'] = "Legacy";
$_Lang['source_label_console'] = "Console";
$_Lang['popup_version'] = "Verzia";
$_Lang['popup_updated'] = "Aktualizované";
$_Lang['popup_author'] = "Autor";
$_Lang['popup_downloads'] = "Stiahnutí";
$_Lang['popup_source'] = "Zdroj";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "Otvoriť repozitár";
$_Lang['popup_loading'] = "Načítava sa...";
$_Lang['popup_readme_missing'] = "README.md pre tento balík zatiaľ nebol nájdený.";
$_Lang['popup_copy_command'] = "Kopírovať príkaz";
$_Lang['popup_copied'] = "Skopírované";
$_Lang['dev_badge'] = "DEV";
$_Lang['dev_package_warning'] = "Dev balík: zatiaľ bez vydania, neodporúča sa pre produkciu.";

/* Installation by file-upload */
$_Lang['install_file'] = "Inštalácia z archívu";
$_Lang['choose_file_msg'] = "Vyberte súbor";
$_Lang['install_file_btn'] = "Inštalovať";
$_Lang['install_file_success'] = "Inštalácia dokončená";
$_Lang['install_file_artifact_queued'] = 'Composer balík %1$s %2$s je zaradený na inštaláciu ako systémová úloha #%3$s. Plánovač ho nainštaluje z nahraného archívu.';
$_Lang['install_file_artifact_no_version'] = 'Archív obsahuje Composer balík %1$s, ale bez verzie. Pridajte "version" do jeho composer.json alebo uveďte verziu v názve súboru, napr. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer balík %1$s sa nepodarilo zaradiť do frontu: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Archív vyzerá ako Composer balík, ale %1$s nie je platný JSON s názvom balíka "name". Nič nebolo nainštalované.';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank">Načo vlastný repozitár</a></li>
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank">Ako pridať balík do repozitára</a></li>
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank">Ako správne zostaviť balík na inštaláciu</a></li>';

?>
