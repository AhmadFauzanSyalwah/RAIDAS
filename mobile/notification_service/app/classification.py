
from typing import Any


def _normalize(value: Any) -> str:
    if value is None:
        return ""
    return str(value).strip().upper().replace(" ", "_")


def _severity_from_status(status: str) -> int | None:
    mapping = {
        "NORMAL": 0,
        "AMAN": 0,
        "WASPADA": 1,
        "SIAGA": 1,
        "BAHAYA": 2,
    }
    return mapping.get(status)


def _normalize_overall_status(status: str) -> str:
    mapping = {
        "NORMAL": "AMAN",
        "AMAN": "AMAN",
        "WASPADA": "SIAGA",
        "SIAGA": "SIAGA",
        "BAHAYA": "BAHAYA",
    }
    return mapping[status]


def classify_snapshot(data: dict) -> dict:
    """
    Status utama mengikuti ketinggian_air.status_air,
    sama seperti dashboard mobile.

    status_sensor tidak membatalkan status utama yang
    sudah tersedia di Firebase.

    Kekeruhan hanya menjadi informasi komponen tambahan,
    bukan pengganti status utama drainase.
    """

    water = data.get("ketinggian_air") or {}
    turbidity = data.get("kekeruhan_air") or {}

    water_status = _normalize(water.get("status_air"))
    water_sensor = _normalize(water.get("status_sensor"))

    severity = _severity_from_status(water_status)

    if severity is None:
        return {
            "valid": False,
            "status": None,
            "reason": (
                "Status ketinggian_air.status_air kosong "
                "atau tidak dikenal."
            ),
            "components": {},
        }

    # Status air adalah sumber utama seperti dashboard.
    overall_status = _normalize_overall_status(water_status)

    components = {
        "air": water_status,
    }

    # Informasi sensor tetap dicatat untuk diagnostik.
    if water_sensor:
        components["sensor_air"] = water_sensor

    turbidity_sensor = _normalize(
        turbidity.get("status_sensor")
    )
    calibration = _normalize(
        turbidity.get("status_kalibrasi")
    )
    turbidity_status = _normalize(
        turbidity.get("status_kekeruhan")
    )

    try:
        ntu = float(turbidity.get("nilai_ntu"))
    except (TypeError, ValueError):
        ntu = -1

    if (
        turbidity_sensor == "VALID"
        and calibration == "TERKALIBRASI"
        and ntu >= 0
        and turbidity_status
    ):
        components["kekeruhan"] = turbidity_status

    return {
        "valid": True,
        "status": overall_status,
        "reason": None,
        "components": components,
    }
