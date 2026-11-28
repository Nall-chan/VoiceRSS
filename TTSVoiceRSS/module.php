<?php

declare(strict_types=1);

/**
 * @addtogroup ttsvoicerss
 * @{
 *
 * @file          module.php
 *
 * @author        Michael Tröger <micha@nall-chan.net>
 * @copyright     2019 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       2.30
 */
require_once dirname(__DIR__) . '/libs/VoiceRSSLib.php';

use VoiceRSS\Api;
use VoiceRSS\Attribute;
use VoiceRSS\FormAction;
use VoiceRSS\FormField;
use VoiceRSS\Ident;
use VoiceRSS\InstanceStatus;
use VoiceRSS\Property;
use VoiceRSS\Timer;

/**
 * TTSVoiceRSS ist die Klasse für das Modul 'TTS VoiceRSS'.
 * Erweitert IPSModuleStrict.
 */
class TTSVoiceRSS extends IPSModuleStrict
{
    /** Präfix der Instanz-Funktionen (module.json). */
    public const Prefix = 'TTSV';

    /** Version, mit der abgekündigte Instanz-Funktionen entfernt werden. */
    public const DeprecatedRemovalVersion = '2.40';

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyString(Property::Apikey, '');
        $this->RegisterPropertyString(Property::Language, 'de-de');
        $this->RegisterPropertyString(Property::Voice, '');
        $this->RegisterPropertyInteger(Property::Speed, 0);
        $this->RegisterPropertyString(Property::Codec, 'MP3');
        $this->RegisterPropertyString(Property::Sample, '8khz_8bit_mono');
        $this->RegisterPropertyBoolean(Property::MediaDescription, true);
        $this->RegisterPropertyBoolean(Property::AllowAnyPath, false);
        $this->RegisterPropertyInteger(Property::DailyLimit, 350);
        $this->RegisterAttributeBoolean(Attribute::InfoWritten, false);
        $this->RegisterAttributeString(Attribute::CounterDate, '');
        $this->RegisterTimer(Timer::ResetCounter, 0, 'IPS_RequestAction($_IPS[\'TARGET\'], \'' . FormAction::ResetCounter . '\', true);');
    }

    /**
     * Interne Funktion des SDK.
     * Vorhandene Instanzen (Version 2.22 und älter):
     * - werden markiert, damit deren Beschreibung nicht erneut vorbelegt wird.
     * - dürfen weiterhin Dateien außerhalb des Symcon Datenverzeichnisses schreiben.
     * Neue Instanzen haben keine gespeicherte Konfiguration.
     */
    public function Migrate(string $JSONData): string
    {
        //Never delete this line!
        parent::Migrate($JSONData);
        $Data = json_decode($JSONData);
        if (!is_object($Data) || !isset($Data->configuration) || !is_object($Data->configuration) || empty((array) $Data->configuration)) {
            return '';
        }
        $Changed = false;
        if (!property_exists($Data->configuration, Property::AllowAnyPath)) {
            $Data->configuration->{Property::AllowAnyPath} = true;
            $Changed = true;
        }
        if (!isset($Data->attributes) || !is_object($Data->attributes)) {
            $Data->attributes = new stdClass();
        }
        if (($Data->attributes->{Attribute::InfoWritten} ?? false) !== true) {
            $Data->attributes->{Attribute::InfoWritten} = true;
            $Changed = true;
        }
        return $Changed ? json_encode($Data) : '';
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        if (!$this->ReadAttributeBoolean(Attribute::InfoWritten)) {
            // Beschreibung nur einmalig beim Anlegen vorbelegen, danach gehört sie dem Nutzer.
            IPS_SetInfo($this->InstanceID, $this->Translate('Register at https://www.voicerss.org/'));
            $this->WriteAttributeBoolean(Attribute::InfoWritten, true);
        }
        $this->MaintainCounterVariables();
        $this->SetStatus($this->GetConfigurationStatus());
    }

    /**
     * Interne Funktion des SDK.
     * Ergänzt die Auswahl der Sprachen und der zur Sprache passenden Stimmen
     * sowie den Test-Button (Download einer Testansage mit den gespeicherten Einstellungen).
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $Language = Api::NormalizeLanguage($this->ReadPropertyString(Property::Language)) ?? '';
        $Codec = Api::NormalizeCodec($this->ReadPropertyString(Property::Codec)) ?? Api::Codecs[0];
        $this->UpdateFormItems($Form['elements'], function (array &$Item) use ($Language): void
        {
            switch ($Item['name'] ?? '') {
                case Property::Language:
                    $Item['options'] = $this->GetLanguageOptions();
                    $Item['onChange'] = 'IPS_RequestAction($id, \'' . FormAction::LanguageChanged . '\', json_encode([\'' . Property::Language . '\' => $' . Property::Language . ', \'' . Property::Voice . '\' => $' . Property::Voice . ']));';
                    break;
                case Property::Voice:
                    $Item['options'] = $this->GetVoiceOptions($Language, $this->ReadPropertyString(Property::Voice));
                    break;
            }
        });
        $this->UpdateFormItems($Form['actions'], function (array &$Item) use ($Codec): void
        {
            switch ($Item['name'] ?? '') {
                case FormField::TestText:
                    $Item['value'] = $this->Translate('This is a test of the VoiceRSS text to speech service.');
                    break;
                case FormField::TestButton:
                    $Item['download'] = 'VoiceRSS-Test.' . strtolower($Codec);
                    $Item['onClick'] = [
                        '$Data = ' . self::Prefix . '_GetBase64DataContent($id, $' . FormField::TestText . ');',
                        'if ($Data !== false) {',
                        '    echo \'data:' . Api::MimeTypes[$Codec] . ';base64,\' . $Data;',
                        '}'
                    ];
                    break;
            }
        });
        return json_encode($Form);
    }

    /**
     * Interne Funktion des SDK.
     * Wird vom Konfigurationsformular aufgerufen.
     *
     * @param string $Ident Aktion (FormAction)
     * @param mixed  $Value Wert der Aktion
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case FormAction::LanguageChanged:
                $Data = json_decode((string) $Value, true);
                $Language = Api::NormalizeLanguage((string) ($Data[Property::Language] ?? '')) ?? '';
                $Voice = Api::NormalizeVoice((string) ($Data[Property::Voice] ?? ''), $Language) ?? '';
                $this->UpdateFormField(Property::Voice, 'options', json_encode($this->GetVoiceOptions($Language, $Voice)));
                $this->UpdateFormField(Property::Voice, 'value', $Voice);
                return;
            case FormAction::ResetCounter:
                $this->ResetCounterIfNewDay();
                $this->SetTimerInterval(Timer::ResetCounter, Api::MillisecondsToMidnight(time()));
                return;
        }
        echo sprintf($this->Translate('Invalid ident: %s'), $Ident) . PHP_EOL;
    }

    //################# PUBLIC

    /**
     * IPS-Instanz-Funktion 'TTSV_GenerateFile'
     * Erzeugt eine Audiodatei mit den Einstellungen der Instanz.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Filename Der Dateiname in dem abgespeichert wird.
     *                         Relative Dateinamen werden im Ordner media des Symcon Datenverzeichnisses abgelegt.
     *
     * @return bool True bei Erfolg, sonst false.
     */
    public function GenerateFile(string $Text, string $Filename): bool
    {
        return $this->GenerateFileEx($Text, $Filename, ...$this->GetDefaultParameters());
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GenerateFileEx'
     * Erzeugt eine Audiodatei.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Filename Der Dateiname in dem abgespeichert wird.
     *                         Relative Dateinamen werden im Ordner media des Symcon Datenverzeichnisses abgelegt.
     * @param string $Format   Das Ziel-Format (Samplerate)
     * @param string $Codec    Der Ziel-Codec
     * @param string $Language Die zu verwendende Sprache
     * @param int    $Speed    Die Sprachgeschwindigkeit (-10 bis 10)
     * @param string $Voice    Die zu verwendende Stimme, leer für die Standardstimme der Sprache
     *
     * @return bool True bei Erfolg, sonst false.
     */
    public function GenerateFileEx(string $Text, string $Filename, string $Format, string $Codec, string $Language, int $Speed, string $Voice): bool
    {
        if (!$this->PrepareRequest($Text, $Format, $Codec, $Language, $Speed, $Voice)) {
            return false;
        }
        $File = Api::ResolveFilename(Api::AddFileExtension(trim($Filename), $Codec), IPS_GetKernelDir());
        if ($File === false) {
            echo $this->Translate('Invalid filename.') . PHP_EOL;
            return false;
        }
        // realpath löst '..' und Verknüpfungen auf, damit die Prüfung des Datenverzeichnisses nicht umgangen werden kann.
        $Directory = realpath(dirname($File));
        if (($Directory === false) || !is_dir($Directory)) {
            echo sprintf($this->Translate('Directory does not exist: %s'), dirname($File)) . PHP_EOL;
            return false;
        }
        if (!$this->ReadPropertyBoolean(Property::AllowAnyPath)) {
            $KernelDir = realpath(IPS_GetKernelDir());
            if (($KernelDir === false) || !Api::IsInsideDirectory($Directory, $KernelDir)) {
                echo sprintf($this->Translate('Path outside of the Symcon data directory is not allowed: %s'), $Directory) . PHP_EOL;
                return false;
            }
        }
        $File = $Directory . DIRECTORY_SEPARATOR . basename($File);
        $Result = $this->LoadTTSFile($Text, $Format, $Codec, $Language, $Speed, $Voice);
        if ($Result === false) {
            return false;
        }
        if (@file_put_contents($File, $Result, LOCK_EX) === false) {
            $this->SendDebug('Write file error', $File, 0);
            echo sprintf($this->Translate('Error on writing file: %s'), $File) . PHP_EOL;
            return false;
        }
        $this->SendDebug('Write file', $File, 0);
        return true;
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GetBase64DataContent'
     * Erzeugt Base64-kodierte Audiodaten zur Weiterverarbeitung mit den Einstellungen der Instanz.
     *
     * @param string $Text Der zu erzeugende Text
     *
     * @return string|false Die Base64-kodierten Audiodaten. False im Fehlerfall.
     */
    public function GetBase64DataContent(string $Text): false|string
    {
        return $this->GetBase64DataContentEx($Text, ...$this->GetDefaultParameters());
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GetBase64DataContentEx'
     * Erzeugt Base64-kodierte Audiodaten zur Weiterverarbeitung.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Format   Das Ziel-Format (Samplerate)
     * @param string $Codec    Der Ziel-Codec
     * @param string $Language Die zu verwendende Sprache
     * @param int    $Speed    Die Sprachgeschwindigkeit (-10 bis 10)
     * @param string $Voice    Die zu verwendende Stimme, leer für die Standardstimme der Sprache
     *
     * @return string|false Die Base64-kodierten Audiodaten. False im Fehlerfall.
     */
    public function GetBase64DataContentEx(string $Text, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|string
    {
        $Result = $this->GetAudioData($Text, $Format, $Codec, $Language, $Speed, $Voice);
        return ($Result === false) ? false : base64_encode($Result);
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GetDataContent'
     * Abgekündigt, wird mit Version 2.40 entfernt. Ersatz: TTSV_GetBase64DataContent.
     * Erzeugt Rohdaten zur Weiterverarbeitung mit den Einstellungen der Instanz.
     *
     * @deprecated 2.30 Ersatz: GetBase64DataContent
     *
     * @param string $Text Der zu erzeugende Text
     *
     * @return string|false Die Rohdaten der Sprachdatei. False im Fehlerfall.
     */
    public function GetDataContent(string $Text): false|string
    {
        $this->LogDeprecated('GetDataContent', 'GetBase64DataContent');
        return $this->GetLegacyDataContent($Text, ...$this->GetDefaultParameters());
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GetDataContentEx'
     * Abgekündigt, wird mit Version 2.40 entfernt. Ersatz: TTSV_GetBase64DataContentEx.
     * Erzeugt Rohdaten zur Weiterverarbeitung.
     *
     * @deprecated 2.30 Ersatz: GetBase64DataContentEx
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Format   Das Ziel-Format (Samplerate)
     * @param string $Codec    Der Ziel-Codec
     * @param string $Language Die zu verwendende Sprache
     * @param int    $Speed    Die Sprachgeschwindigkeit (-10 bis 10)
     * @param string $Voice    Die zu verwendende Stimme, leer für die Standardstimme der Sprache
     *
     * @return string|false Die Rohdaten der Sprachdatei. False im Fehlerfall.
     */
    public function GetDataContentEx(string $Text, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|string
    {
        $this->LogDeprecated('GetDataContentEx', 'GetBase64DataContentEx');
        return $this->GetLegacyDataContent($Text, $Format, $Codec, $Language, $Speed, $Voice);
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GenerateMediaObject'
     * Erzeugt/befüllt ein Medienobjekt im Objektbaum mit den Einstellungen der Instanz.
     *
     * @param string $Text    Der zu erzeugende Text
     * @param int    $MediaID ID des zu befüllenden Medienobjektes, 0 für das Medienobjekt unterhalb der Instanz.
     *
     * @return int|false Die ID des befüllten Medienobjektes. False im Fehlerfall.
     */
    public function GenerateMediaObject(string $Text, int $MediaID): false|int
    {
        return $this->GenerateMediaObjectEx($Text, $MediaID, ...$this->GetDefaultParameters());
    }

    /**
     * IPS-Instanz-Funktion 'TTSV_GenerateMediaObjectEx'
     * Erzeugt/befüllt ein Medienobjekt im Objektbaum.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param int    $MediaID  ID des zu befüllenden Medienobjektes, 0 für das Medienobjekt unterhalb der Instanz.
     * @param string $Format   Das Ziel-Format (Samplerate)
     * @param string $Codec    Der Ziel-Codec
     * @param string $Language Die zu verwendende Sprache
     * @param int    $Speed    Die Sprachgeschwindigkeit (-10 bis 10)
     * @param string $Voice    Die zu verwendende Stimme, leer für die Standardstimme der Sprache
     *
     * @return int|false Die ID des befüllten Medienobjektes. False im Fehlerfall.
     */
    public function GenerateMediaObjectEx(string $Text, int $MediaID, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|int
    {
        if (!$this->PrepareRequest($Text, $Format, $Codec, $Language, $Speed, $Voice)) {
            return false;
        }
        if ($MediaID == 0) {
            $MediaID = $this->FindOwnMediaID();
        }
        if ($MediaID) {
            if (!IPS_MediaExists($MediaID)) {
                echo $this->Translate('Media object does not exist.') . PHP_EOL;
                return false;
            }
            if (IPS_GetMedia($MediaID)['MediaType'] != MEDIATYPE_SOUND) {
                echo $this->Translate('Media object is not of type sound.') . PHP_EOL;
                return false;
            }
        }
        $Result = $this->LoadTTSFile($Text, $Format, $Codec, $Language, $Speed, $Voice);
        if ($Result === false) {
            return false;
        }
        if (!$MediaID) {
            $MediaID = IPS_CreateMedia(MEDIATYPE_SOUND);
            IPS_SetMediaCached($MediaID, true);
            IPS_SetName($MediaID, 'Voice');
            IPS_SetParent($MediaID, $this->InstanceID);
            IPS_SetIdent($MediaID, Ident::Voice);
        }

        $OldFilename = IPS_GetMedia($MediaID)['MediaFile'];
        $Filename = Api::MediaFilename($MediaID, $Codec);
        IPS_SetMediaFile($MediaID, $Filename, false);
        IPS_SetMediaContent($MediaID, base64_encode($Result));
        $this->RemoveOldMediaFile($MediaID, $OldFilename, $Filename);
        if ($this->ReadPropertyBoolean(Property::MediaDescription)) {
            IPS_SetInfo($MediaID, $Text);
        }
        return $MediaID;
    }

    //################# PRIVATE

    /**
     * Liefert die Parameter für die ...Ex Funktionen aus den Einstellungen der Instanz.
     *
     * @return array Format, Codec, Language, Speed, Voice
     */
    private function GetDefaultParameters(): array
    {
        return [
            $this->ReadPropertyString(Property::Sample),
            $this->ReadPropertyString(Property::Codec),
            $this->ReadPropertyString(Property::Language),
            $this->ReadPropertyInteger(Property::Speed),
            $this->ReadPropertyString(Property::Voice)
        ];
    }

    /**
     * Sucht das eigene Medienobjekt unterhalb der Instanz.
     *
     * @return int ID des Medienobjektes, 0 wenn es nicht existiert.
     */
    private function FindOwnMediaID(): int
    {
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $ChildID) {
            if (IPS_GetObject($ChildID)['ObjectIdent'] === Ident::Voice) {
                return $ChildID;
            }
        }
        return 0;
    }

    /**
     * Entfernt die vorherige Datei eines Medienobjektes, wenn sich der Dateiname geändert hat (z.B. anderer Codec).
     * Es werden nur Dateien entfernt, die nach dem Schema dieses Moduls für dieses Medienobjekt angelegt wurden.
     *
     * @param int    $MediaID     ID des Medienobjektes
     * @param string $OldFilename Bisheriger Dateiname
     * @param string $NewFilename Neuer Dateiname
     */
    private function RemoveOldMediaFile(int $MediaID, string $OldFilename, string $NewFilename): void
    {
        if (($OldFilename === '') || ($OldFilename === $NewFilename) || !Api::IsOwnMediaFilename($OldFilename, $MediaID)) {
            return;
        }
        $File = IPS_GetKernelDir() . $OldFilename;
        if (is_file($File) && @unlink($File)) {
            $this->SendDebug('Remove old media file', $File, 0);
        }
    }

    /**
     * Legt die Variablen des Anfragezählers an, setzt den Zähler bei Tageswechsel zurück und plant den Timer.
     * Die Variable des Restkontingents existiert nur bei einem begrenzten Plan (Hinweis im Formular).
     */
    private function MaintainCounterVariables(): void
    {
        $this->RegisterVariableInteger(Ident::RequestsToday, $this->Translate('Requests today (this instance)'), [
            'PRESENTATION'        => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON'                => 'hashtag'
        ], 1);
        $Limited = $this->ReadPropertyInteger(Property::DailyLimit) > 0;
        $this->MaintainVariable(Ident::RequestsRemaining, $this->Translate('Remaining requests today (estimated)'), VARIABLETYPE_INTEGER, [
            'PRESENTATION'        => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
            'ICON'                => 'gauge'
        ], 2, $Limited);
        $this->ResetCounterIfNewDay();
        $this->UpdateRemainingRequests();
        $this->SetTimerInterval(Timer::ResetCounter, Api::MillisecondsToMidnight(time()));
    }

    /**
     * Setzt den Anfragezähler zurück, wenn er sich auf einen anderen Tag bezieht.
     */
    private function ResetCounterIfNewDay(): void
    {
        $Today = date('Y-m-d');
        if ($this->ReadAttributeString(Attribute::CounterDate) === $Today) {
            return;
        }
        $this->WriteAttributeString(Attribute::CounterDate, $Today);
        $this->SetValue(Ident::RequestsToday, 0);
        $this->UpdateRemainingRequests();
        $this->SendDebug('Counter', 'Reset for ' . $Today, 0);
    }

    /**
     * Zählt eine von VoiceRSS beantwortete Anfrage.
     */
    private function CountRequest(): void
    {
        $this->ResetCounterIfNewDay();
        $this->SetValue(Ident::RequestsToday, $this->GetValue(Ident::RequestsToday) + 1);
        $this->UpdateRemainingRequests();
    }

    /**
     * Berechnet das Restkontingent aus Tageslimit und Zähler.
     */
    private function UpdateRemainingRequests(): void
    {
        $Remaining = Api::RemainingRequests($this->ReadPropertyInteger(Property::DailyLimit), $this->GetValue(Ident::RequestsToday));
        if ($Remaining !== null) {
            $this->SetRemainingRequests($Remaining);
        }
    }

    /**
     * Schreibt das Restkontingent, sofern die Variable existiert (begrenzter Plan).
     *
     * @param int $Remaining Verbleibende Anfragen
     */
    private function SetRemainingRequests(int $Remaining): void
    {
        if ($this->ReadPropertyInteger(Property::DailyLimit) > 0) {
            $this->SetValue(Ident::RequestsRemaining, $Remaining);
        }
    }

    /**
     * Prüft, ob GetDataContent(Ex) die Audiodaten Base64-kodiert liefern muss (Rust-Edition von Symcon).
     *
     * @return bool True bei der Rust-Edition.
     */
    private function ReturnsBase64(): bool
    {
        return Api::IsRustRevision(IPS_GetKernelRevision());
    }

    /**
     * Prüft die Parameter und liefert die Audiodaten (binär).
     *
     * @return string|false Audiodaten, false im Fehlerfall (Meldung wurde ausgegeben).
     */
    private function GetAudioData(string $Text, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|string
    {
        if (!$this->PrepareRequest($Text, $Format, $Codec, $Language, $Speed, $Voice)) {
            return false;
        }
        return $this->LoadTTSFile($Text, $Format, $Codec, $Language, $Speed, $Voice);
    }

    /**
     * Verhalten der abgekündigten Funktionen GetDataContent(Ex): Binärdaten.
     * Die Rust-Edition verlangt gültiges UTF-8 als Rückgabewert, dort wird auf Base64 weitergeleitet.
     *
     * @return string|false Audiodaten, false im Fehlerfall (Meldung wurde ausgegeben).
     */
    private function GetLegacyDataContent(string $Text, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|string
    {
        if ($this->ReturnsBase64()) {
            return $this->GetBase64DataContentEx($Text, $Format, $Codec, $Language, $Speed, $Voice);
        }
        return $this->GetAudioData($Text, $Format, $Codec, $Language, $Speed, $Voice);
    }

    /**
     * Meldet den Aufruf einer abgekündigten Instanz-Funktion als Warnung im Log.
     * Kein echo, damit der Rückgabewert beim Aufrufer ankommt.
     *
     * @param string $Old Name der abgekündigten Methode
     * @param string $New Name der Ersatz-Methode
     */
    private function LogDeprecated(string $Old, string $New): void
    {
        $this->LogMessage(sprintf(
            $this->Translate('%s is deprecated and will be removed in version %s. Please use %s instead.'),
            self::Prefix . '_' . $Old,
            self::DeprecatedRemovalVersion,
            self::Prefix . '_' . $New
        ), KL_WARNING);
    }

    /**
     * Wendet eine Funktion auf alle Elemente eines Formularbereichs an, auch innerhalb von Layouts und Panels.
     *
     * @param array    $Items    Elemente (elements, actions oder items)
     * @param callable $Callback Funktion, die ein Element per Referenz erhält
     */
    private function UpdateFormItems(array &$Items, callable $Callback): void
    {
        foreach ($Items as &$Item) {
            $Callback($Item);
            if (isset($Item['items']) && is_array($Item['items'])) {
                $this->UpdateFormItems($Item['items'], $Callback);
            }
        }
        unset($Item);
    }

    /**
     * Liefert die Auswahl der Sprachen für das Formular, alphabetisch nach übersetztem Namen.
     *
     * @return array Optionen für ein Select
     */
    private function GetLanguageOptions(): array
    {
        $Options = [];
        foreach (Api::LanguageNames as $Code => $Name) {
            $Options[] = ['caption' => $this->Translate($Name), 'value' => $Code];
        }
        // Umlaute für die Sortierung ersetzen, strcoll hängt von der Locale des PHP-Prozesses ab.
        $SortKey = fn (string $Caption): string => strtr($Caption, ['Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss']);
        usort($Options, fn (array $a, array $b): int => strcasecmp($SortKey($a['caption']), $SortKey($b['caption'])));
        return $Options;
    }

    /**
     * Liefert die Auswahl der Stimmen einer Sprache für das Formular.
     * Eine ungültige, aber gespeicherte Stimme wird markiert mit angezeigt, damit sie im Formular sichtbar bleibt.
     *
     * @param string $Language Sprache in der Schreibweise der API
     * @param string $Voice    Aktuell gewählte Stimme
     *
     * @return array Optionen für ein Select
     */
    private function GetVoiceOptions(string $Language, string $Voice): array
    {
        $Voices = Api::Languages[$Language] ?? [];
        $Default = array_key_first($Voices);
        $Options = [[
            'caption' => ($Default === null) ? $this->Translate('Default voice') : sprintf($this->Translate('Default voice (%s)'), $Default),
            'value'   => ''
        ]];
        foreach ($Voices as $Name => $Gender) {
            $Options[] = ['caption' => $Name . ' (' . $this->Translate($Gender) . ')', 'value' => $Name];
        }
        if (($Voice !== '') && (Api::NormalizeVoice($Voice, $Language) === null)) {
            $Options[] = ['caption' => sprintf($this->Translate('%s (invalid for this language)'), $Voice), 'value' => $Voice];
        }
        return $Options;
    }

    /**
     * Liefert den Status, der sich aus der Konfiguration der Instanz ergibt.
     *
     * @return int Status (InstanceStatus)
     */
    private function GetConfigurationStatus(): int
    {
        if (trim($this->ReadPropertyString(Property::Apikey)) == '') {
            return InstanceStatus::NoApiKey;
        }
        $Language = Api::NormalizeLanguage($this->ReadPropertyString(Property::Language));
        if (($Language === null) || (Api::NormalizeVoice($this->ReadPropertyString(Property::Voice), $Language) === null)) {
            return InstanceStatus::InvalidVoice;
        }
        return InstanceStatus::Active;
    }

    /**
     * Prüft Api-Key, Text und alle Parameter vor dem Senden und bringt die Parameter in die Schreibweise der API.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Format   Das Ziel-Format (Samplerate), wird normalisiert
     * @param string $Codec    Der Ziel-Codec, wird normalisiert
     * @param string $Language Die zu verwendende Sprache, wird normalisiert
     * @param int    $Speed    Die Sprachgeschwindigkeit
     * @param string $Voice    Die zu verwendende Stimme, wird normalisiert
     *
     * @return bool True wenn alles gültig ist, sonst false (Meldung wurde ausgegeben).
     */
    private function PrepareRequest(string $Text, string &$Format, string &$Codec, string &$Language, int $Speed, string &$Voice): bool
    {
        if (trim($this->ReadPropertyString(Property::Apikey)) == '') {
            $this->SetStatus(InstanceStatus::NoApiKey);
            $this->SendDebug('Api-Key Error', 'Api-Key not set.', 0);
            echo $this->Translate('Api-Key not set.') . PHP_EOL;
            return false;
        }
        if (trim($Text) == '') {
            echo $this->Translate('Text is empty.') . PHP_EOL;
            return false;
        }
        if (strlen($Text) > Api::MaxTextLength) {
            echo sprintf($this->Translate('Text is too long (max. %d KB).'), Api::MaxTextLength / 1024) . PHP_EOL;
            return false;
        }
        $NormalizedFormat = Api::NormalizeFormat($Format);
        if ($NormalizedFormat === null) {
            echo sprintf($this->Translate('Invalid format: %s'), $Format) . PHP_EOL;
            return false;
        }
        $NormalizedCodec = Api::NormalizeCodec($Codec);
        if ($NormalizedCodec === null) {
            echo sprintf($this->Translate('Invalid codec: %s'), $Codec) . PHP_EOL;
            return false;
        }
        $NormalizedLanguage = Api::NormalizeLanguage($Language);
        if ($NormalizedLanguage === null) {
            echo sprintf($this->Translate('Invalid language: %s'), $Language) . PHP_EOL;
            return false;
        }
        if (!Api::IsValidSpeed($Speed)) {
            echo sprintf($this->Translate('Invalid speed: %d (allowed %d to %d).'), $Speed, Api::SpeedMin, Api::SpeedMax) . PHP_EOL;
            return false;
        }
        $NormalizedVoice = Api::NormalizeVoice($Voice, $NormalizedLanguage);
        if ($NormalizedVoice === null) {
            echo sprintf($this->Translate('Invalid voice %s for language %s.'), $Voice, $NormalizedLanguage) . PHP_EOL;
            return false;
        }
        $Format = $NormalizedFormat;
        $Codec = $NormalizedCodec;
        $Language = $NormalizedLanguage;
        $Voice = $NormalizedVoice;
        return true;
    }

    /**
     * Übergibt den Text an VoiceRSS und liefert die Audiodaten.
     * Die Parameter müssen vorher mit PrepareRequest geprüft worden sein.
     *
     * @param string $Text     Der zu erzeugende Text
     * @param string $Format   Das Ziel-Format (Samplerate)
     * @param string $Codec    Der Ziel-Codec
     * @param string $Language Die zu verwendende Sprache
     * @param int    $Speed    Die Sprachgeschwindigkeit
     * @param string $Voice    Die zu verwendende Stimme
     *
     * @return string|false Die Rohdaten der Sprachdatei, false im Fehlerfall (Meldung wurde ausgegeben).
     */
    private function LoadTTSFile(string $Text, string $Format, string $Codec, string $Language, int $Speed, string $Voice): false|string
    {
        $ApiData = [
            'key' => trim($this->ReadPropertyString(Property::Apikey)),
            'src' => $Text,
            'hl'  => $Language,
            'r'   => (string) $Speed,
            'c'   => $Codec,
            'f'   => $Format
        ];
        if ($Voice != '') {
            $ApiData['v'] = $Voice;
        }
        if (Api::IsSsml($Text)) {
            // Text beginnt mit <speak>: als SSML übergeben (setzt ein Abo mit SSML voraus).
            $ApiData['ssml'] = 'true';
            $this->SendDebug('SSML', 'true', 0);
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, Api::Url);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: */*', 'Connection: close']);
        curl_setopt($ch, CURLOPT_FAILONERROR, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($ApiData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT_MS, Api::ConnectTimeout);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, Api::Timeout);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        $ResponseHeaders = [];
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, string $Header) use (&$ResponseHeaders): int
        {
            if (trim($Header) !== '') {
                $ResponseHeaders[] = trim($Header);
            }
            return strlen($Header);
        });

        $this->SendDebug('DoWebRequest', $Text, 0);
        $Response = curl_exec($ch);
        $HttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $this->SendDebug('WebRequest Header', implode("\r\n", $ResponseHeaders), 0);

        if ($Response === false) {
            $CurlError = curl_error($ch);
            $this->SendDebug('WebRequest Error', $HttpCode . ' ' . $CurlError, 0);
            $Detail = ($HttpCode >= 400) ? 'HTTP ' . $HttpCode : $CurlError;
            echo sprintf($this->Translate('Error on get voice data: %s'), $Detail) . PHP_EOL;
            return false;
        }
        $this->SendDebug('WebRequest Result', $HttpCode . ' (' . strlen($Response) . ' bytes)', 0);
        // Jede von VoiceRSS beantwortete Anfrage zählen, auch abgelehnte.
        $this->CountRequest();

        $Error = Api::ParseError($Response);
        if ($Error !== null) {
            $this->SendDebug('ERROR', $Error, 0);
            $Status = Api::StatusForError($Error);
            if ($Status !== null) {
                $this->SetStatus($Status);
            }
            if ($Status === InstanceStatus::SubscriptionLimit) {
                // VoiceRSS meldet das Kontingent als erschöpft, das ist genauer als die eigene Schätzung.
                $this->SetRemainingRequests(0);
            }
            echo sprintf($this->Translate('Error on get voice data: %s'), $this->Translate($Error)) . PHP_EOL;
            return false;
        }
        // Ein Fehlerstatus der API (201, 202) wird nach erfolgreichem Abruf durch den Status der Konfiguration ersetzt.
        $Status = $this->GetConfigurationStatus();
        if ($this->GetStatus() != $Status) {
            $this->SetStatus($Status);
        }
        return $Response;
    }
}

/* @} */
