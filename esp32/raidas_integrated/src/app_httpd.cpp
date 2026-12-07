#include <Arduino.h>

#include "esp_http_server.h"
#include "esp_timer.h"
#include "esp_camera.h"
#include "img_converters.h"
#include "fb_gfx.h"
#include "esp32-hal-ledc.h"
#include "sdkconfig.h"

#include "camera_index.h"
#include "board_config.h"

// Fungsi yang didefinisikan di main.cpp
void prepareLightForCapture();
void finishLightForCapture();

httpd_handle_t camera_httpd = NULL;
httpd_handle_t stream_httpd = NULL;

static const char *TAG = "camera_httpd";

static esp_err_t capture_handler(httpd_req_t *req) {

    Serial.println("\n=== PERMINTAAN CAPTURE DITERIMA ===");

    // Periksa cahaya dan nyalakan LED jika kondisi gelap
    prepareLightForCapture();

    // Ambil gambar setelah persiapan pencahayaan
    camera_fb_t *fb = esp_camera_fb_get();

    // LED dimatikan setelah proses pengambilan gambar
    finishLightForCapture();

    if (!fb) {
        Serial.println("Gagal mengambil gambar!");
        httpd_resp_send_500(req);
        return ESP_FAIL;
    }

    httpd_resp_set_type(req, "image/jpeg");

    esp_err_t res;

    if (fb->format == PIXFORMAT_JPEG) {
        res = httpd_resp_send(
            req,
            (const char *)fb->buf,
            fb->len
        );

        Serial.printf(
            "Gambar berhasil dikirim: %u bytes\n",
            (unsigned int)fb->len
        );
    } else {
        httpd_resp_send_500(req);
        res = ESP_FAIL;
    }

    esp_camera_fb_return(fb);

    return res;
}

static const httpd_uri_t capture_uri = {
    .uri = "/capture",
    .method = HTTP_GET,
    .handler = capture_handler,
    .user_ctx = NULL
};

void startCameraServer() {
    httpd_config_t config = HTTPD_DEFAULT_CONFIG();

    config.server_port = 80;

    httpd_uri_t index_uri = {
        .uri = "/",
        .method = HTTP_GET,
        .handler = [](httpd_req_t *req) -> esp_err_t {
            httpd_resp_set_type(req, "text/html");
            httpd_resp_set_hdr(req, "Content-Encoding", "gzip");

            return httpd_resp_send(
                req,
                (const char *)index_ov2640_html_gz,
                index_ov2640_html_gz_len
            );
        },
        .user_ctx = NULL
    };

    if (httpd_start(&camera_httpd, &config) == ESP_OK) {
        httpd_register_uri_handler(camera_httpd, &index_uri);
        httpd_register_uri_handler(camera_httpd, &capture_uri);

        Serial.println("Camera HTTP server started!");
        Serial.println("Endpoint: /capture");
    }
}
