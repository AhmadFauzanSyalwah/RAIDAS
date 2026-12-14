import logging

from firebase_admin import messaging


logger = logging.getLogger("raidas_notification")

TOPIC_WARGA = "raidas_warga"


def send_status_notification(
    previous_status: str,
    current_status: str,
    components: dict,
    dry_run: bool = True,
) -> str | None:

    titles = {
        "AMAN": "Kondisi Drainase Aman",
        "SIAGA": "Waspada Kondisi Drainase",
        "BAHAYA": "Peringatan Bahaya Drainase",
    }

    descriptions = {
        "AMAN": "Kondisi drainase saat ini terpantau aman.",
        "SIAGA": "Kondisi drainase memerlukan perhatian warga.",
        "BAHAYA": (
            "Kondisi drainase berada dalam tingkat bahaya. "
            "Harap waspada."
        ),
    }

    if current_status not in titles:
        raise ValueError(
            f"Status RAIDAS tidak dikenal: {current_status}"
        )

    component_text = ", ".join(
        f"{name}: {status}"
        for name, status in components.items()
    ) or "Tidak ada rincian komponen."

    message = messaging.Message(
        topic=TOPIC_WARGA,
        notification=messaging.Notification(
            title=titles[current_status],
            body=(
                f"{descriptions[current_status]} "
                f"Perubahan status: {previous_status} -> "
                f"{current_status}. Rincian: {component_text}"
            ),
        ),
        data={
            "type": "raidas_status_change",
            "previous_status": previous_status,
            "current_status": current_status,
            "components": component_text,
        },
    )

    message_id = messaging.send(
        message,
        dry_run=dry_run,
    )

    if dry_run:
        logger.info(
            "DRY RUN FCM berhasil divalidasi. "
            "Tidak ada notifikasi yang dikirim. "
            "Status: %s -> %s | Topik: %s",
            previous_status,
            current_status,
            TOPIC_WARGA,
        )
    else:
        logger.info(
            "FCM berhasil dikirim. Message ID: %s | "
            "Status: %s -> %s",
            message_id,
            previous_status,
            current_status,
        )

    return message_id
