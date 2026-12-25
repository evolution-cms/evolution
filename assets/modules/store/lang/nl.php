<?php
/*List pack */
$_Lang['version'] = "Versie";
$_Lang['suthor'] = "auteur";
$_Lang['date'] = "Uitgebracht";
$_Lang['downloads'] = "Geupload";
$_Lang['install'] = "Installeer";
$_Lang['reinstall'] = "Herstellen";
$_Lang['update'] = "Updaten";
$_Lang['installed'] = "Voltooid";
$_Lang['installed2'] = "Geinstalleerd";
$_Lang['exit'] = "Sluit";
$_Lang['alert_overwrite'] = "Installeren van deze add-on zal uw bestaande overschrijven. Verder gaan?";

/*Main*/
$_Lang['store_name'] = "Pakket Manager";
$_Lang['category'] = "Categorieën";

/*Login form*/
$_Lang['enter_in_own_repository'] = "Inloggen opslagplaats";
$_Lang['password'] = "Wachtwoord";
$_Lang['enter'] = "Inloggen";
$_Lang['email'] = "E-mail";
$_Lang['register'] = "Registreren";
$_Lang['own_repository'] = "Mijn opslagplaats";
$_Lang['login_errors'] = "Fout e-mailadres of wachtwoord";

/* & Tpl filters */
$_Lang['s1_1_reated_on'] = "Gemaakt";
$_Lang['s1_2_name'] = "Titel";
$_Lang['s1_3_position'] = "Positie";
$_Lang['s1_4_published'] = "Updaten";
$_Lang['s2_1_up'] = "Aflopend";
$_Lang['s2_2_down'] = "Oplopend";
$_Lang['search'] = "Zoeken binnen categorie:";
$_Lang['check_updates'] = "Controleren op updates";
$_Lang['check_updates_title'] = "Nu zoeken naar nieuwe versies van Evolution CMS en de add-ons, zonder op de dagelijkse controle te wachten";
$_Lang['check_updates_done'] = "Update-informatie vernieuwd: de pakketlijst toont de nieuwste versies. Open de startpagina om de systeemversie en verouderde add-ons te zien:";
$_Lang['check_updates_dashboard'] = "Start";
$_Lang['check_updates_partial'] = "Update-informatie vernieuwd, maar de pakketcatalogus kon niet worden opgehaald of opgeslagen: de lijst hieronder is mogelijk verouderd. Open de startpagina om de systeemversie en verouderde add-ons te zien:";
$_Lang['check_updates_failed'] = "Controleren op updates is mislukt. Probeer het later opnieuw.";
$_Lang['more'] = "Meer";
$_Lang['sort_by'] = "Sorteren op:";
$_Lang['sort_default'] = "Standaard";
$_Lang['sort_title_asc'] = "Naam ↑";
$_Lang['sort_title_desc'] = "Naam ↓";
$_Lang['sort_downloads_asc'] = "Installaties ↑";
$_Lang['sort_downloads_desc'] = "Installaties ↓";
$_Lang['console_category'] = "Packages";
$_Lang['console_install_title'] = "Installeren via console";
$_Lang['console_install_intro'] = "Dit pakket gebruikt de nieuwe Laravel/composer extras-flow.";
$_Lang['console_install_step_open_core'] = "1. Ga naar de core-map van dit project:";
$_Lang['console_install_step_run_artisan'] = "2. Voer het artisan-commando uit:";
$_Lang['console_install_command_label'] = "Commando";
$_Lang['console_install_note'] = "Voor nu toont Store hier alleen het commando. De installatie blijft in de console-flow zodat de module niets stilletjes wijzigt.";
$_Lang['console_install_source_label'] = "Bron";
$_Lang['system_task_remedy_title'] = "Het pakket is niet geïnstalleerd. Je kunt toestaan wat het nodig heeft:";
$_Lang['system_task_remedy_replace'] = "Verwijder {package}: het kan niet samen met het nieuwe pakket worden geïnstalleerd. De instellingen en gegevens ervan blijven behouden.";
$_Lang['system_task_remedy_all_dependencies'] = "Wijzig geïnstalleerde pakketten waarvan de versies zijn vergrendeld (--with-all-dependencies). Dit kunnen ook pakketten van Evolution CMS zelf zijn.";
$_Lang['system_task_remedy_changes'] = "Naast het pakket zelf zou Composer het volgende wijzigen:";
$_Lang['system_task_remedy_allow'] = "Toestaan en installeren";
$_Lang['source_label_legacy'] = "Legacy";
$_Lang['source_label_console'] = "Console";
$_Lang['popup_version'] = "Versie";
$_Lang['popup_updated'] = "Bijgewerkt";
$_Lang['popup_author'] = "Auteur";
$_Lang['popup_downloads'] = "Downloads";
$_Lang['popup_source'] = "Bron";
$_Lang['popup_readme'] = "README";
$_Lang['popup_open_repo'] = "Repository openen";
$_Lang['popup_loading'] = "Laden...";
$_Lang['popup_readme_missing'] = "README.md is nog niet gevonden voor dit pakket.";
$_Lang['popup_copy_command'] = "Commando kopiëren";
$_Lang['popup_copied'] = "Gekopieerd";
$_Lang['dev_badge'] = "DEV";
$_Lang['dev_package_warning'] = "Dev-pakket: nog geen release, niet aanbevolen voor productie.";

/* Installation by file-upload */
$_Lang['install_file'] = "Installatie vanuit .zip bestand";
$_Lang['choose_file_msg'] = "Selecteer bestand";
$_Lang['install_file_btn'] = "Installeer";
$_Lang['install_file_success'] = "Installatie voltooid";
$_Lang['install_file_artifact_queued'] = 'Composer-pakket %1$s %2$s staat in de wachtrij voor installatie als systeemtaak #%3$s. De planner installeert het vanuit het geüploade archief.';
$_Lang['install_file_artifact_no_version'] = 'Het archief bevat Composer-pakket %1$s, maar zonder versie. Voeg "version" toe aan de composer.json of zet de versie in de bestandsnaam, bijv. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer-pakket %1$s kon niet in de wachtrij worden gezet: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Het archief lijkt op een Composer-pakket, maar %1$s is geen geldige JSON met een pakketnaam "name". Er is niets geïnstalleerd.';

/* faq */
$_Lang['faq'] = '
<li><a href="https://extras.evo.im/faq/whatfor.html" target="_blank">Waarom heb je een opslagplaats nodig?</a></li>
<li><a href="https://extras.evo.im/faq/howtoadd.html" target="_blank">Hoe voeg je een pakket toe aan de opslagplaats?</a></li>
<li><a href="https://extras.evo.im/faq/howtocollect.html" target="_blank">Hoe maak je een pakket voor de opslagplaats?</a></li>';

?>
