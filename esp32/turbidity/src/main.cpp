
#include <Arduino.h>

#define TURBIDITY_PIN 3

void setup() {
  Serial.begin(115200);
  delay(2000);

  analogReadResolution(12);
  analogSetPinAttenuation(TURBIDITY_PIN, ADC_11db);

  Serial.println();
  Serial.println("================================");
  Serial.println("    TEST SENSOR TURBIDITY");
  Serial.println("================================");
  Serial.println("Pengujian dimulai...");
}

void loop() {
  int adcValue = analogRead(TURBIDITY_PIN);

  float voltage = analogReadMilliVolts(TURBIDITY_PIN) / 1000.0;

  Serial.print("Nilai ADC: ");
  Serial.print(adcValue);

  Serial.print(" | Tegangan: ");
  Serial.print(voltage, 3);

  Serial.println(" V");

  delay(1333);
}
