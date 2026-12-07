
#include <Arduino.h>

// Pin sensor ultrasonik AJ-SR04M
#define TRIG_PIN 14
#define ECHO_PIN 21

#define SOUND_SPEED 0.0343

void setup() {
  Serial.begin(115200);
  delay(2000);

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  digitalWrite(TRIG_PIN, LOW);

  Serial.println();
  Serial.println("================================");
  Serial.println("   TEST SENSOR WATER LEVEL");
  Serial.println("================================");
  Serial.println("Pengujian dimulai...");
}

void loop() {
  // Mengirim pulsa trigger
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);

  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  // Membaca durasi pantulan
  unsigned long duration = pulseIn(ECHO_PIN, HIGH, 30000);

  if (duration == 0) {
    Serial.println("Gagal membaca sensor");
  } else {
    float distance = duration * SOUND_SPEED / 2;

    Serial.print("Jarak permukaan air: ");
    Serial.print(distance, 2);
    Serial.println(" cm");
  }

  delay(1000);
}
