<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Pakiet Composer %1$s %2$s został dodany do kolejki instalacji jako zadanie systemowe #%3$s. Harmonogram zainstaluje go z przesłanego archiwum.';
$_Lang['install_file_artifact_no_version'] = 'Archiwum zawiera pakiet Composer %1$s, ale bez wersji. Dodaj "version" do jego composer.json lub podaj wersję w nazwie pliku, np. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Nie udało się dodać pakietu Composer %1$s do kolejki: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Archiwum wygląda jak pakiet Composer, ale %1$s nie jest poprawnym JSON z nazwą pakietu "name". Nic nie zostało zainstalowane.';

$_Lang['more'] = 'Więcej';
$_Lang['check_updates'] = 'Sprawdź aktualizacje';
$_Lang['check_updates_title'] = 'Wyszukaj teraz nowe wersje Evolution CMS i dodatków, bez czekania na codzienne sprawdzenie';
$_Lang['check_updates_done'] = 'Informacje o aktualizacjach zostały odświeżone: lista pakietów pokazuje najnowsze wersje. Otwórz stronę startową, aby zobaczyć wersję systemu i nieaktualne dodatki:';
$_Lang['check_updates_dashboard'] = 'Start';
$_Lang['check_updates_partial'] = 'Informacje o aktualizacjach zostały odświeżone, ale nie udało się pobrać ani zapisać katalogu pakietów: poniższa lista może być nieaktualna. Otwórz stronę startową, aby zobaczyć wersję systemu i nieaktualne dodatki:';
$_Lang['check_updates_failed'] = 'Nie udało się sprawdzić aktualizacji. Spróbuj ponownie później.';
$_Lang['system_task_remedy_title'] = 'Pakiet nie został zainstalowany. Możesz zezwolić na to, czego potrzebuje:';
$_Lang['system_task_remedy_replace'] = 'Usuń {package}: nie można go zainstalować razem z nowym pakietem. Jego ustawienia i dane pozostaną.';
$_Lang['system_task_remedy_all_dependencies'] = 'Zmień zainstalowane pakiety, których wersje są zablokowane (--with-all-dependencies). Mogą to być także pakiety samego Evolution CMS.';
$_Lang['system_task_remedy_changes'] = 'Oprócz samego pakietu Composer zmieniłby:';
$_Lang['system_task_remedy_allow'] = 'Zezwól i zainstaluj';
