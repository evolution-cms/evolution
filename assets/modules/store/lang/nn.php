<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Composer-pakken %1$s %2$s står i kø for installering som systemoppgåve #%3$s. Planleggjaren installerer han frå det opplasta arkivet.';
$_Lang['install_file_artifact_no_version'] = 'Arkivet inneheld Composer-pakken %1$s, men utan versjon. Legg til "version" i composer.json-fila eller skriv versjonen i filnamnet, t.d. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer-pakken %1$s kunne ikkje setjast i kø: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Arkivet ser ut som ein Composer-pakke, men %1$s er ikkje gyldig JSON med eit pakkenamn "name". Ingenting vart installert.';

$_Lang['more'] = 'Meir';
$_Lang['check_updates'] = 'Sjå etter oppdateringar';
$_Lang['check_updates_title'] = 'Sjå etter nye versjonar av Evolution CMS og utvidingane no, utan å venta på den daglege kontrollen';
$_Lang['check_updates_done'] = 'Oppdateringsinformasjonen er henta på nytt: pakkelista viser dei nyaste versjonane. Opna startsida for å sjå systemversjonen og utdaterte utvidingar:';
$_Lang['check_updates_dashboard'] = 'Hjem';
$_Lang['check_updates_partial'] = 'Oppdateringsinformasjonen er henta på nytt, men pakkekatalogen kunne ikkje hentast eller lagrast: lista nedanfor kan vere utdatert. Opna startsida for å sjå systemversjonen og utdaterte utvidingar:';
$_Lang['check_updates_failed'] = 'Kunne ikkje sjå etter oppdateringar. Prøv igjen seinare.';
$_Lang['system_task_remedy_title'] = 'Pakken vart ikkje installert. Du kan tillate det han treng:';
$_Lang['system_task_remedy_replace'] = 'Fjern {package}: han kan ikkje installerast saman med den nye pakken. Innstillingane og dataa hans blir verande.';
$_Lang['system_task_remedy_all_dependencies'] = 'Endre installerte pakkar som er låste til versjonane sine (--with-all-dependencies). Dette kan òg gjelde pakkar som høyrer til sjølve Evolution CMS.';
$_Lang['system_task_remedy_changes'] = 'I tillegg til sjølve pakken ville Composer endre:';
$_Lang['system_task_remedy_allow'] = 'Tillat og installer';
