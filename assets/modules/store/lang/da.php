<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Composer-pakken %1$s %2$s er sat i kø til installation som systemopgave #%3$s. Planlæggeren installerer den fra det uploadede arkiv.';
$_Lang['install_file_artifact_no_version'] = 'Arkivet indeholder Composer-pakken %1$s, men uden version. Tilføj "version" til dens composer.json, eller angiv versionen i filnavnet, f.eks. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer-pakken %1$s kunne ikke sættes i kø: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Arkivet ligner en Composer-pakke, men %1$s er ikke gyldig JSON med et pakkenavn "name". Intet blev installeret.';

$_Lang['more'] = 'Mere';
$_Lang['check_updates'] = 'Søg efter opdateringer';
$_Lang['check_updates_title'] = 'Søg efter nye versioner af Evolution CMS og udvidelserne nu uden at vente på den daglige kontrol';
$_Lang['check_updates_done'] = 'Opdateringsoplysningerne er genindlæst: pakkelisten viser de nyeste versioner. Åbn startsiden for at se systemversionen og forældede udvidelser:';
$_Lang['check_updates_dashboard'] = 'Startside';
$_Lang['check_updates_partial'] = 'Opdateringsoplysningerne er genindlæst, men pakkekataloget kunne ikke hentes eller gemmes: listen nedenfor kan være forældet. Åbn startsiden for at se systemversionen og forældede udvidelser:';
$_Lang['check_updates_failed'] = 'Kunne ikke søge efter opdateringer. Prøv igen senere.';
$_Lang['system_task_remedy_title'] = 'Pakken blev ikke installeret. Du kan tillade det, den kræver:';
$_Lang['system_task_remedy_replace'] = 'Fjern {package}: den kan ikke installeres sammen med den nye pakke. Dens indstillinger og data bevares.';
$_Lang['system_task_remedy_all_dependencies'] = 'Skift installerede pakker, der er låst til deres versioner (--with-all-dependencies). Det kan også omfatte pakker, der hører til selve Evolution CMS.';
$_Lang['system_task_remedy_changes'] = 'Ud over selve pakken vil Composer ændre:';
$_Lang['system_task_remedy_allow'] = 'Tillad og installer';
