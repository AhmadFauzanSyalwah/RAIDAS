import cv2
import os

video_path = "lokasi-proyek/video/titik4.mp4"
folder_output = "lokasi-proyek/frame_mentah/titik4"
interval_detik = 0.5

os.makedirs(folder_output, exist_ok=True)

print(os.path.exists(video_path))
video = cv2.VideoCapture(video_path)
fps = video.get(cv2.CAP_PROP_FPS)
langkah = max(1, int(fps * interval_detik))

nomor_frame = 0
tersimpan = 0

while True:
    berhasil, frame = video.read()
    if not berhasil:
        break
    if nomor_frame % langkah == 0:
        nama_file = f"{folder_output}/titik4_{tersimpan:03d}.jpg"
        cv2.imwrite(nama_file, frame)
        tersimpan += 1
    nomor_frame += 1

video.release()
print("Selesai, tersimpan:", tersimpan)