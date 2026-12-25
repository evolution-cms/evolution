<?php
/*
 * Keys missing here are shown in English: StoreContextService::loadLanguage()
 * loads en.php first and this file on top of it.
 */

/* Installation by file-upload */
$_Lang['install_file_artifact_queued'] = 'Composer-paketti %1$s %2$s on jonossa asennettavaksi järjestelmätehtävänä #%3$s. Ajastin asentaa sen ladatusta arkistosta.';
$_Lang['install_file_artifact_no_version'] = 'Arkisto sisältää Composer-paketin %1$s, mutta ilman versiota. Lisää "version" sen composer.json-tiedostoon tai kirjoita versio tiedostonimeen, esim. %2$s-1.0.0.zip.';
$_Lang['install_file_artifact_failed'] = 'Composer-pakettia %1$s ei voitu lisätä jonoon: %2$s';
$_Lang['install_file_artifact_invalid'] = 'Arkisto näyttää Composer-paketilta, mutta %1$s ei ole kelvollista JSONia, jossa on paketin nimi "name". Mitään ei asennettu.';

$_Lang['more'] = 'Lisää';
$_Lang['check_updates'] = 'Tarkista päivitykset';
$_Lang['check_updates_title'] = 'Etsi Evolution CMS:n ja lisäosien uusia versioita nyt odottamatta päivittäistä tarkistusta';
$_Lang['check_updates_done'] = 'Päivitystiedot päivitetty: pakettiluettelo näyttää uusimmat versiot. Avaa etusivu nähdäksesi järjestelmän version ja vanhentuneet lisäosat:';
$_Lang['check_updates_dashboard'] = 'Alkuun';
$_Lang['check_updates_partial'] = 'Päivitystiedot päivitetty, mutta pakettikatalogia ei voitu noutaa tai tallentaa: alla oleva luettelo voi olla vanhentunut. Avaa etusivu nähdäksesi järjestelmän version ja vanhentuneet lisäosat:';
$_Lang['check_updates_failed'] = 'Päivityksiä ei voitu tarkistaa. Yritä myöhemmin uudelleen.';
$_Lang['system_task_remedy_title'] = 'Pakettia ei asennettu. Voit sallia sen, mitä se tarvitsee:';
$_Lang['system_task_remedy_replace'] = 'Poista {package}: sitä ei voi asentaa yhdessä uuden paketin kanssa. Sen asetukset ja tiedot säilyvät.';
$_Lang['system_task_remedy_all_dependencies'] = 'Muuta asennettuja paketteja, joiden versiot on lukittu (--with-all-dependencies). Mukana voi olla myös paketteja, jotka kuuluvat itse Evolution CMS -järjestelmään.';
$_Lang['system_task_remedy_changes'] = 'Itse paketin lisäksi Composer muuttaisi seuraavia:';
$_Lang['system_task_remedy_allow'] = 'Salli ja asenna';
