[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FVoiceRSS%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-tts-von-voicerss/38137)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FVoiceRSS%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/VoiceRSS/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/VoiceRSS/actions)
[![Run Tests](https://github.com/Nall-chan/VoiceRSS/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/VoiceRSS/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# VoiceRSS für Symcon <!-- omit in toc -->

Text-to-Speech (Sprachausgabe) über den Online-Dienst [VoiceRSS](https://www.voicerss.org/) in Symcon nutzen.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [Vorbemerkungen](#vorbemerkungen)
  - [Zur Library](#zur-library)
  - [Zur Integration von Geräten](#zur-integration-von-geräten)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
  - [Audiodatei erzeugen](#audiodatei-erzeugen)
  - [Medienobjekt befüllen](#medienobjekt-befüllen)
  - [Rohdaten erzeugen](#rohdaten-erzeugen)
  - [Parameter der Ex-Funktionen](#parameter-der-ex-funktionen)
  - [SSML](#ssml)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Text in Sprache umwandeln, 49 Sprachen mit 100 Stimmen.
- Ergebnis als Audiodatei speichern, in ein Medienobjekt schreiben oder als Rohdaten liefern.
- Sprache, Stimme, Geschwindigkeit, Codec und Audioformat als Standard in der Instanz, abweichend pro Aufruf über die `...Ex` Funktionen.
- SSML für Pausen, Betonung und Aussprache (abhängig vom VoiceRSS-Plan).
- Testansage direkt aus dem Konfigurationsformular herunterladen.
- Anfragen des Tages zählen und das Restkontingent des VoiceRSS-Plans schätzen.

## Vorbemerkungen

### Zur Library

Die Library enthält ein Modul, welches die Anfragen an VoiceRSS stellt. Die Wiedergabe der erzeugten Audiodaten übernehmen andere Module oder eigene Skripte (z. B. Medienobjekte, Media Player oder Lautsprecher-Module).  
Es werden alle Parameter der [VoiceRSS API](https://www.voicerss.org/api/) unterstützt. SSML wird verwendet, wenn der Text mit dem Element `<speak>` beginnt.

### Zur Integration von Geräten

Für die Nutzung wird ein API-Key von VoiceRSS benötigt. Er wird bei der kostenlosen Registrierung auf [voicerss.org](https://www.voicerss.org/) vergeben.  
Der kostenlose Plan erlaubt 350 Anfragen pro Tag, weitere Pläne siehe [VoiceRSS Preise](https://www.voicerss.org/pricing/). SSML ist laut Preisliste erst ab dem Plan `Business` enthalten.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- API-Key von [VoiceRSS](https://www.voicerss.org/)
- Internetverbindung des Symcon-Servers

## 3. Software-Installation

Über den Module Store das Modul `VoiceRSS` hinzufügen.

![Module Store](imgs/install.png)

## 4. Einrichten der Instanzen in Symcon

Die Instanz ist im Dialog `Instanz hinzufügen` unter dem Hersteller `VoiceRSS` zu finden.

![Instanz hinzufügen](imgs/create.png)

**Konfigurationsseite:**

![Konfigurationsseite](imgs/config.png)

| Eigenschaft                                                              | Name             |   Typ   |  Standardwert  | Beschreibung                                                                                                                                  |
| :----------------------------------------------------------------------- | :--------------- | :-----: | :------------: | :-------------------------------------------------------------------------------------------------------------------------------------------- |
| Api-Key                                                                  | Apikey           | string  |                | API-Key von VoiceRSS                                                                                                                          |
| Sprache                                                                  | Language         | string  |     de-de      | Sprachcode, z. B. `de-de`, `de-at`, `en-us` (Liste siehe [VoiceRSS API](https://www.voicerss.org/api/))                                        |
| Sprachgeschwindigkeit                                                    | Speed            | integer |       0        | -10 (langsam) bis 10 (schnell)                                                                                                                |
| Stimme                                                                   | Voice            | string  |                | Name der Stimme, muss zur Sprache passen (z. B. `Hanna`, `Lina`, `Jonas` bei `de-de`). Leer für die Standardstimme der Sprache                  |
| Audio-Codec                                                              | Codec            | string  |      MP3       | `MP3`, `WAV`, `AAC`, `OGG` oder `CAF`                                                                                                         |
| Audioformat (Abtastrate, Bittiefe, Kanäle)                               | Sample           | string  | 8khz_8bit_mono | z. B. `44khz_16bit_stereo`, `alaw_8khz_mono`, `ulaw_22khz_stereo`                                                                             |
| Gesprochenen Text in die Beschreibung des Medienobjekts schreiben        | MediaDescription |  bool   |      true      | Setzt bei `TTSV_GenerateMediaObject(Ex)` den Text als Beschreibung des Medienobjekts                                                         |
| VoiceRSS-Plan (Anfragen pro Tag)                                         | DailyLimit       | integer |      350       | Tageslimit für die Berechnung des Restkontingents: `350` = Free, `1000` = Advanced, `5500` = Premium, `20000` = Premium Plus, `100000` = Business, `0` = Enterprise (unbegrenzt) |
| Schreiben von Dateien außerhalb des Symcon-Datenverzeichnisses erlauben  | AllowAnyPath     |  bool   |     false      | Experteneinstellung. Erlaubt `TTSV_GenerateFile(Ex)` absolute Pfade außerhalb des Symcon-Datenverzeichnisses. Bei Instanzen, die vor Version 2.30 angelegt wurden, aktiv |

Beispiel zum Setzen per Skript:

```php
IPS_SetProperty(12345, 'Language', 'de-de');
IPS_SetProperty(12345, 'Voice', 'Jonas');
IPS_SetProperty(12345, 'Codec', 'MP3');
IPS_SetProperty(12345, 'Sample', '44khz_16bit_stereo');
IPS_ApplyChanges(12345);
```

Im Aktionsbereich kann mit den **gespeicherten** Einstellungen eine Testansage erzeugt und heruntergeladen werden. Ungespeicherte Änderungen im Formular werden dafür nicht verwendet.

**Status der Instanz:**

| Code | Bedeutung                                                     |
| :--: | :------------------------------------------------------------ |
| 102  | Aktiv                                                         |
| 104  | Kein Api-Key gesetzt                                          |
| 201  | Api-Key ungültig oder Konto inaktiv (Meldung von VoiceRSS)    |
| 202  | Abonnement abgelaufen oder Anfragelimit überschritten         |
| 203  | Die konfigurierte Stimme passt nicht zur gewählten Sprache    |

Die Status 201 und 202 werden gesetzt, wenn VoiceRSS eine Anfrage entsprechend ablehnt. Nach der nächsten erfolgreichen Anfrage ist die Instanz wieder aktiv.

## 5. Statusvariablen

| Ident             | Name                              |   Typ   | Beschreibung                                                                                              |
| :---------------- | :-------------------------------- | :-----: | :-------------------------------------------------------------------------------------------------------- |
| RequestsToday     | Anfragen heute (diese Instanz)    | integer | Anzahl der heute von VoiceRSS beantworteten Anfragen dieser Instanz, auch abgelehnte                       |
| RequestsRemaining | Restkontingent heute (geschätzt)  | integer | Tageslimit des gewählten Plans abzüglich `Anfragen heute`. Entfällt beim Plan Enterprise (unbegrenzt)      |

> [!IMPORTANT]
> VoiceRSS bietet keine Abfrage des verbleibenden Kontingents. Der Zähler zählt nur die Anfragen **dieser Instanz**. Anfragen anderer Instanzen, Systeme oder Anwendungen mit demselben API-Key werden nicht erfasst, daher ist das Restkontingent nur eine Schätzung. Meldet VoiceRSS das Kontingent als erschöpft, wird das Restkontingent auf `0` gesetzt und die Instanz geht in den Status 202.

Der Zähler wird um Mitternacht (Zeit des Symcon-Servers) zurückgesetzt. Wann VoiceRSS seinen Tageszähler zurücksetzt, ist nicht dokumentiert.  
Beim Wechsel auf den Plan Enterprise (unbegrenzt) wird die Variable `Restkontingent heute (geschätzt)` gelöscht. Darauf weist auch das Konfigurationsformular hin.

`TTSV_GenerateMediaObject` mit der `MediaID` `0` legt unterhalb der Instanz zusätzlich ein Medienobjekt (Typ Sound, Ident `Voice`) an und verwendet es bei weiteren Aufrufen erneut.

## 6. Visualisierung

### Kachel Visualisierung

Die beiden Statusvariablen werden als Zahlenwerte mit Symbol angezeigt. Eine eigene Kachel hat das Modul nicht.

### WebFront Visualisierung

Die beiden Statusvariablen werden als Zahlenwerte angezeigt. Die Symbole (Font Awesome) zeigt das klassische WebFront nicht an.

## 7. PHP-Befehlsreferenz

Alle Funktionen melden Fehler (z. B. fehlender Api-Key, ungültige Parameter, Fehlermeldungen von VoiceRSS) als Fehlermeldung an den Aufrufer und liefern dann `false`.

### Audiodatei erzeugen

```php
bool TTSV_GenerateFile(integer $InstanzID, string $Text, string $Filename);
bool TTSV_GenerateFileEx(integer $InstanzID, string $Text, string $Filename, string $Format, string $Codec, string $Language, integer $Speed, string $Voice);
```

Erzeugt eine Audiodatei. `TTSV_GenerateFile` verwendet die Einstellungen der Instanz, `TTSV_GenerateFileEx` die übergebenen Parameter (siehe [Parameter der Ex-Funktionen](#parameter-der-ex-funktionen)).

- `$Text`: Der zu sprechende Text, maximal 100 KB.
- `$Filename`: Dateiname mit oder ohne Endung. Fehlt die zum Codec passende Endung (z. B. `.mp3`), wird sie ergänzt.
  - Ein relativer Dateiname wird im Ordner `media` des Symcon-Datenverzeichnisses gespeichert (z. B. `C:\ProgramData\Symcon\media\` unter Windows). Er darf diesen Ordner nicht über `..` verlassen.
  - Ein absoluter Pfad muss im Symcon-Datenverzeichnis liegen, außer die Eigenschaft `AllowAnyPath` ist aktiv.
  - Der Zielordner muss existieren, eine vorhandene Datei wird überschrieben.

Rückgabe: `true`, wenn die Datei geschrieben wurde.

```php
// Erzeugt C:\ProgramData\Symcon\media\Ansage.mp3 (Windows) mit den Einstellungen der Instanz
TTSV_GenerateFile(12345, 'Dies ist ein Test.', 'Ansage');
```

### Medienobjekt befüllen

```php
integer TTSV_GenerateMediaObject(integer $InstanzID, string $Text, integer $MediaID);
integer TTSV_GenerateMediaObjectEx(integer $InstanzID, string $Text, integer $MediaID, string $Format, string $Codec, string $Language, integer $Speed, string $Voice);
```

Schreibt die Audiodaten in ein Medienobjekt.

- `$MediaID`: ID eines vorhandenen Medienobjekts vom Typ Sound. Mit `0` wird das Medienobjekt unterhalb der Instanz verwendet und beim ersten Aufruf angelegt.
- Die Datei des Medienobjekts heißt danach `media/<MediaID>.<codec>`. Bei einem Wechsel des Codecs wird die alte Datei dieses Schemas entfernt.
- Ist `MediaDescription` aktiv, wird der Text als Beschreibung des Medienobjekts gesetzt.

Rückgabe: die ID des befüllten Medienobjekts.

```php
$MediaID = TTSV_GenerateMediaObject(12345, 'Die Haustür ist offen.', 0);
```

### Rohdaten erzeugen

```php
string TTSV_GetBase64DataContent(integer $InstanzID, string $Text);
string TTSV_GetBase64DataContentEx(integer $InstanzID, string $Text, string $Format, string $Codec, string $Language, integer $Speed, string $Voice);
```

Liefert die Audiodaten Base64-kodiert zur Weiterverarbeitung in eigenen Skripten. Mit `base64_decode` erhält man die Audiodatei, für ein Medienobjekt (`IPS_SetMediaContent`) kann der Wert direkt verwendet werden.  
Symcon begrenzt den Rückgabewert einer Instanz-Funktion auf 1 MB, durch die Base64-Kodierung entspricht das etwa 750 KB Audiodaten. Bei langen Texten oder hohen Audioformaten (z. B. `48khz_16bit_stereo` als `WAV`) besser `TTSV_GenerateFile` verwenden.

```php
$Data = TTSV_GetBase64DataContentEx(12345, 'Guten Morgen.', '22khz_16bit_mono', 'MP3', 'de-at', 0, '');
if ($Data !== false) {
    file_put_contents(IPS_GetKernelDir() . 'media' . DIRECTORY_SEPARATOR . 'Morgen.mp3', base64_decode($Data));
}
```

> [!WARNING]
> `TTSV_GetDataContent` und `TTSV_GetDataContentEx` (Binärdaten) sind veraltet und werden mit Version 2.40 entfernt. Jeder Aufruf schreibt eine Warnung in das Log. Bitte auf `TTSV_GetBase64DataContent` bzw. `TTSV_GetBase64DataContentEx` umstellen.

### Parameter der Ex-Funktionen

Groß- und Kleinschreibung spielt bei allen Werten keine Rolle.

| Parameter   | Erlaubte Werte                                                                                                                                               |
| :---------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$Format`   | `8khz`, `11khz`, `12khz`, `16khz`, `22khz`, `24khz`, `32khz`, `44khz`, `48khz` je mit `_8bit_` oder `_16bit_` und `mono` oder `stereo` (z. B. `44khz_16bit_stereo`), sowie `alaw_` bzw. `ulaw_` mit `8khz`, `11khz`, `22khz`, `44khz` und `_mono` oder `_stereo` (z. B. `alaw_8khz_mono`) |
| `$Codec`    | `MP3`, `WAV`, `AAC`, `OGG`, `CAF`                                                                                                                            |
| `$Language` | Sprachcode laut [VoiceRSS API](https://www.voicerss.org/api/), z. B. `de-de`, `de-at`, `de-ch`, `en-gb`, `en-us`                                              |
| `$Speed`    | -10 bis 10, `0` ist normal                                                                                                                                   |
| `$Voice`    | Name einer Stimme der gewählten Sprache laut [VoiceRSS API](https://www.voicerss.org/api/) (z. B. `Hanna`, `Lina`, `Jonas` bei `de-de`), leer für die Standardstimme |

### SSML

Beginnt der Text mit dem Element `<speak>` (optional nach einer XML-Deklaration), wird er als [SSML](https://learn.microsoft.com/de-de/azure/ai-services/speech-service/speech-synthesis-markup) an VoiceRSS übergeben. SSML ist nur in VoiceRSS-Plänen ab `Business` enthalten, sonst meldet die Funktion „Das Abonnement unterstützt kein SSML!“.

```php
TTSV_GenerateFile(12345, '<speak version="1.0" xml:lang="de-DE">Achtung <break time="500ms"/> Fenster offen.</speak>', 'Warnung');
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Die Statusvariablen dieses Moduls sind nicht bedienbar, eigene Aktionen gibt es nicht.

## 9. Anhang

### 1. GUID der Module

| Modul        | Typ    | GUID                                   |
| :----------- | :----- | :------------------------------------- |
| TTS VoiceRSS | Kern   | {133A6F0D-464E-4FAD-8620-02DB0AB9BFD1} |

### 2. Changelog

**Version 2.30:**  

> [!IMPORTANT]
> Beim Update beachten:
>
> - Relative Dateinamen bei `TTSV_GenerateFile` und `TTSV_GenerateFileEx` werden jetzt im Ordner `media` des Symcon-Datenverzeichnisses gespeichert und dürfen diesen nicht verlassen.
> - Neue Instanzen schreiben Dateien nur innerhalb des Symcon-Datenverzeichnisses. Bei bestehenden Instanzen wird die neue Option zum Aufheben dieser Beschränkung beim Update aktiviert.
> - Alle Parameter werden vor dem Senden geprüft. Ungültige Werte (z. B. eine Stimme, die nicht zur Sprache passt) führen jetzt zu einer Fehlermeldung, statt an VoiceRSS übertragen zu werden.
> - `TTSV_GetDataContent` und `TTSV_GetDataContentEx` sind veraltet und werden mit Version 2.40 entfernt. Jeder Aufruf schreibt eine Warnung in das Log. Ersatz sind `TTSV_GetBase64DataContent` und `TTSV_GetBase64DataContentEx`, sie liefern die Audiodaten Base64-kodiert (`base64_decode` im eigenen Skript).

**Neue Funktionen und Aktionen**  

- TTS VoiceRSS: `TTSV_GetBase64DataContent` und `TTSV_GetBase64DataContentEx`, SSML-Unterstützung (Text beginnt mit `<speak>`), Testansage im Konfigurationsformular herunterladen, Option für die Beschreibung des Medienobjekts, Option zum Schreiben außerhalb des Symcon-Datenverzeichnisses.  

**Neue Statusvariablen**  

- TTS VoiceRSS: `Anfragen heute (diese Instanz)` und `Restkontingent heute (geschätzt)` mit einstellbarem VoiceRSS-Plan. VoiceRSS bietet keine Abfrage des Kontingents, gezählt werden nur die Anfragen dieser Instanz.  

**Geändertes Verhalten**  

- Alle 49 Sprachen von VoiceRSS auswählbar, die Stimme wird aus den zur Sprache passenden Stimmen ausgewählt.  
- Neue Instanz-Status: Api-Key ungültig oder Konto inaktiv (201), Abonnement abgelaufen oder Anfragelimit überschritten (202), Stimme passt nicht zur Sprache (203).  
- Fehlermeldungen, auch die von VoiceRSS, werden übersetzt an den Aufrufer gemeldet.  
- Zeitlimit einer Anfrage von 3 auf 20 Sekunden erhöht, das SSL-Zertifikat von VoiceRSS wird geprüft.  
- Die Beschreibung der Instanz wird nur noch beim Anlegen vorbelegt.  
- Beschriftungen von Audio-Codec und Audioformat im Formular verständlicher.  
- Der Api-Key wird im Formular verdeckt angezeigt.  

**Fehlerbehebungen**  

- Die Dateiendung wurde nicht erkannt, wenn sie großgeschrieben war oder der Pfad sie an anderer Stelle enthielt.  
- Ein Fehler beim Schreiben der Datei führte zum Abbruch statt zu einer Fehlermeldung.  
- Bei einem Wechsel des Codecs blieb die alte Datei des Medienobjekts liegen.  

**Version 2.22:**  

- Version für Symcon 8.1.  

**Version 2.21:**  

- Version für Symcon 7.0.  
  
**Version 2.2:**  

- Sprechgeschwindigkeit und Stimme in der Konfiguration ergänzt.  
- Alle ...Ex Funktionen erwarten jetzt Speed und Voice als Parameter.  
  
**Version 2.1:**  

- Fehler in der Fehlerbehandlung behoben.  

**Version 2.0:**  

- Release für Symcon 5.1 und den Module Store.  

**Version 1.01:**  

- Doku ergänzt.  

**Version 1.0:**  

- Erstes Release.

### 3. Spenden

Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

Symcon-Modul:  
[Custom NC-SA](LICENSE)
