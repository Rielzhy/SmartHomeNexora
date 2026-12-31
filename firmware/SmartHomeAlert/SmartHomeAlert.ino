/*
  Smart Home Alert - ESP32 / ESP8266 (mode dashboard lokal)

  Alat ini menjalankan web server kecil. Dashboard (index.html) membaca data
  langsung dari alat lewat IP-nya, tanpa server Laravel / database.

  Sensor : DHT22 (suhu + kelembapan), HC-SR04 (jarak / gerakan)
  Output : buzzer aktif
  Library (Library Manager): "DHT sensor library" (Adafruit) + "Adafruit Unified Sensor"

  Endpoint (semua GET):
    /data                          -> JSON kondisi terkini
    /set?suhu=45&jarak=30&siaga=1  -> ubah batas alarm dan deteksi gerak
    /diam                          -> bisukan buzzer 60 detik
    /tes                           -> bunyikan buzzer sebentar

  PENTING: pin ECHO HC-SR04 mengeluarkan 5V. Pasang pembagi tegangan
  (mis. 1k seri + 2k ke GND) sebelum masuk ke pin ESP.
*/
#include <DHT.h>
#include <WiFiClientSecure.h>
#if defined(ESP8266)
  #include <ESP8266WiFi.h>
  #include <ESP8266WebServer.h>
  #include <ESP8266HTTPClient.h>
  typedef ESP8266WebServer WebServerT;
#else
  #include <WiFi.h>
  #include <WebServer.h>
  #include <HTTPClient.h>
  typedef WebServer WebServerT;
#endif
#include "config.h"

#if defined(ESP8266)
  const int PIN_DHT = D2, PIN_TRIG = D5, PIN_ECHO = D6, PIN_BUZZER = D7;
#else
  const int PIN_DHT = 4, PIN_TRIG = 5, PIN_ECHO = 18, PIN_BUZZER = 19;
#endif

const unsigned long BACA_MS = 1000;       // jeda baca sensor
const unsigned long DIAM_MS = 60000;      // lama bisu setelah tombol "Matikan alarm"
const unsigned long TELEGRAM_JEDA = 60000; // jeda minimal antar pesan Telegram

WebServerT server(80);
DHT dht(PIN_DHT, DHT22);

float suhu = NAN, lembap = NAN, jarak = 999;
float batasSuhu = DEFAULT_TEMP_LIMIT, batasJarak = DEFAULT_DIST_LIMIT;
bool siaga = DEFAULT_MOTION_ARMED;
bool api = false, gerak = false;
unsigned long terakhirBaca = 0, diamSampai = 0, tesSampai = 0;
unsigned long telegramApi = 0, telegramGerak = 0;
bool pernahApi = false, pernahGerak = false;

// ---------- sensor ----------
float bacaJarakCm() {
  digitalWrite(PIN_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_TRIG, LOW);
  unsigned long us = pulseIn(PIN_ECHO, HIGH, 30000UL);
  return us == 0 ? 999 : us * 0.0343 / 2.0;
}

// ---------- Telegram (opsional) ----------
void kirimTelegram(const String& teks) {
  if (strlen(TELEGRAM_TOKEN) == 0 || strlen(TELEGRAM_CHAT_ID) == 0) return;
  if (WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure klien;
  klien.setInsecure();  // sertifikat tidak diverifikasi: cukup untuk tugas / demo
  HTTPClient http;
  String url = String("https://api.telegram.org/bot") + TELEGRAM_TOKEN + "/sendMessage";
  if (!http.begin(klien, url)) return;
  http.setTimeout(5000);
  http.addHeader("Content-Type", "application/json");
  String body = String("{\"chat_id\":\"") + TELEGRAM_CHAT_ID + "\",\"text\":\"" + teks + "\"}";
  int kode = http.POST(body);
  Serial.printf("Telegram -> %d\n", kode);  // token tidak dicetak
  http.end();
}

// ---------- HTTP ----------
void kepalaCors() {
  server.sendHeader("Access-Control-Allow-Origin", "*");
  server.sendHeader("Access-Control-Allow-Methods", "GET, OPTIONS");
  server.sendHeader("Access-Control-Allow-Headers", "*");
  // Chrome meminta izin ini bila dashboard dibuka dari alamat selain jaringan lokal.
  server.sendHeader("Access-Control-Allow-Private-Network", "true");
  server.sendHeader("Cache-Control", "no-store");
}

bool buzzerBunyi() {
  unsigned long now = millis();
  if (now < tesSampai) return true;
  return (api || gerak) && now >= diamSampai;
}

String angka(float v, int d) { return isnan(v) ? String("null") : String(v, d); }

String buatJson() {
  unsigned long now = millis();
  String j = "{";
  j += "\"suhu\":" + angka(suhu, 1);
  j += ",\"lembap\":" + angka(lembap, 0);
  j += ",\"jarak\":" + String(jarak, 1);
  j += String(",\"api\":") + (api ? "true" : "false");
  j += String(",\"gerak\":") + (gerak ? "true" : "false");
  j += String(",\"alarm\":") + (buzzerBunyi() ? "true" : "false");
  j += String(",\"diam\":") + (now < diamSampai ? "true" : "false");
  j += ",\"batas_suhu\":" + String(batasSuhu, 1);
  j += ",\"batas_jarak\":" + String(batasJarak, 1);
  j += String(",\"siaga\":") + (siaga ? "true" : "false");
  j += ",\"rssi\":" + String(WiFi.RSSI());
  j += ",\"ip\":\"" + WiFi.localIP().toString() + "\"";
  j += ",\"uptime\":" + String(now / 1000);
  j += "}";
  return j;
}

void kirimData() {
  String j = buatJson();
  kepalaCors();
  server.send(200, "application/json", j);
}

void ubahBatas() {
  if (server.hasArg("suhu")) {
    float v = server.arg("suhu").toFloat();
    if (v >= 20 && v <= 100) batasSuhu = v;
  }
  if (server.hasArg("jarak")) {
    float v = server.arg("jarak").toFloat();
    if (v >= 2 && v <= 400) batasJarak = v;
  }
  if (server.hasArg("siaga")) siaga = server.arg("siaga") == "1";
  kirimData();
}

void bisukan() { diamSampai = millis() + DIAM_MS; kirimData(); }
void tesBuzzer() { tesSampai = millis() + 800; kirimData(); }

void tanganiLain() {
  if (server.method() == HTTP_OPTIONS) {   // preflight CORS
    kepalaCors();
    server.send(204);
    return;
  }
  kepalaCors();
  server.send(404, "text/plain", "Tidak ditemukan");
}

// ---------- kirim data ke website ----------
// Ambil angka setelah "nama": pada balasan server; -1 jika tidak ada.
float nilaiBalasan(const String& s, const char* nama) {
  String kunci = String("\"") + nama + "\":";
  int i = s.indexOf(kunci);
  return i < 0 ? -1 : s.substring(i + kunci.length()).toFloat();
}

void kirimCloud() {
  if (strlen(CLOUD_URL) == 0 || WiFi.status() != WL_CONNECTED) return;

  WiFiClientSecure klien;
  klien.setInsecure();  // sertifikat tidak diverifikasi: cukup untuk tugas / demo
  HTTPClient http;
  if (!http.begin(klien, CLOUD_URL)) return;
  http.setTimeout(5000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("x-esp-key", CLOUD_KEY);
  int kode = http.POST(buatJson());
  Serial.printf("Cloud -> %d\n", kode);
  if (kode == 200) {
    String balasan = http.getString();
    if (nilaiBalasan(balasan, "diam") == 1) diamSampai = millis() + DIAM_MS;
    if (nilaiBalasan(balasan, "tes") == 1) tesSampai = millis() + 800;
    float v = nilaiBalasan(balasan, "batas_suhu");
    if (v >= 20 && v <= 100) batasSuhu = v;
    v = nilaiBalasan(balasan, "batas_jarak");
    if (v >= 2 && v <= 400) batasJarak = v;
    v = nilaiBalasan(balasan, "siaga");
    if (v >= 0) siaga = v == 1;
  }
  http.end();
}

// ---------- logika alarm ----------
void evaluasi() {
  api = !isnan(suhu) && suhu >= batasSuhu;
  gerak = siaga && jarak <= batasJarak;

  // kirim Telegram hanya saat alarm baru mulai, dengan jeda agar tidak spam
  unsigned long now = millis();
  if (api && !pernahApi && (telegramApi == 0 || now - telegramApi > TELEGRAM_JEDA)) {
    telegramApi = now;
    kirimTelegram(String("SUHU TINGGI: ") + String(suhu, 1) + " C (batas " + String(batasSuhu, 0) + " C)");
  }
  if (gerak && !pernahGerak && (telegramGerak == 0 || now - telegramGerak > TELEGRAM_JEDA)) {
    telegramGerak = now;
    kirimTelegram(String("GERAKAN terdeteksi, jarak ") + String(jarak, 0) + " cm");
  }
  pernahApi = api;
  pernahGerak = gerak;
}

void sambungWifi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  Serial.print("Menyambung ke Wi-Fi");
  for (int i = 0; i < 40 && WiFi.status() != WL_CONNECTED; i++) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();
  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("Dashboard di: ");
    Serial.println(WiFi.localIP());   // isi IP ini di kolom koneksi dashboard
  } else {
    Serial.println("Wi-Fi gagal. Cek nama dan password (hanya 2,4 GHz).");
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_TRIG, OUTPUT);
  pinMode(PIN_ECHO, INPUT);
  pinMode(PIN_BUZZER, OUTPUT);
  digitalWrite(PIN_BUZZER, LOW);
  dht.begin();
  sambungWifi();

  server.on("/data", HTTP_GET, kirimData);
  server.on("/set", HTTP_GET, ubahBatas);
  server.on("/diam", HTTP_GET, bisukan);
  server.on("/tes", HTTP_GET, tesBuzzer);
  server.onNotFound(tanganiLain);
  server.begin();
}

void loop() {
  server.handleClient();

  static unsigned long terakhirWifi = 0;
  if (WiFi.status() != WL_CONNECTED && millis() - terakhirWifi > 10000) {
    terakhirWifi = millis();
    WiFi.reconnect();
  }

  if (millis() - terakhirBaca >= BACA_MS) {
    terakhirBaca = millis();
    suhu = dht.readTemperature();   // NAN jika sensor gagal dibaca
    lembap = dht.readHumidity();
    jarak = bacaJarakCm();
    evaluasi();

    // kirim berkala, dan langsung saat status alarm berubah
    static unsigned long terakhirCloud = 0;
    static int statusTerkirim = -1;
    int status = (api ? 1 : 0) + (gerak ? 2 : 0);
    if (status != statusTerkirim || millis() - terakhirCloud >= CLOUD_JEDA_MS) {
      terakhirCloud = millis();
      statusTerkirim = status;
      kirimCloud();
      digitalWrite(PIN_BUZZER, buzzerBunyi() ? HIGH : LOW);
    }
  }

  digitalWrite(PIN_BUZZER, buzzerBunyi() ? HIGH : LOW);
}
