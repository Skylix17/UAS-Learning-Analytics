"""
LA-AI — ai_mode.py
Model prediksi performa siswa menggunakan scikit-learn.

Input  (argv[1], JSON string):
  {
    "rata"       : float,   # rata-rata semua nilai siswa ini
    "tertinggi"  : float,   # nilai tertinggi
    "terendah"   : float,   # nilai terendah
    "total"      : int,     # jumlah assessment yang dikerjakan
    "nilai_list" : [float]  # urutan nilai dari terlama ke terbaru
  }

Output (JSON ke stdout):
  {
    "prediksi"    : str,    # "Sangat Baik" | "Baik" | "Cukup" | "Perlu Peningkatan"
    "rekomendasi" : str,
    "score"       : float,  # skor kepercayaan 0-100
    "insights"    : [],
    "probabilitas": {}
  }
"""

import sys
import json
import math
import numpy as np
from sklearn.preprocessing import StandardScaler
from sklearn.neighbors import KNeighborsClassifier

# ── Label ──────────────────────────────────────────────────────────────────
LABELS = ["Perlu Peningkatan", "Cukup", "Baik", "Sangat Baik"]

# ── Data training sintetis ─────────────────────────────────────────────────
# Setiap baris: [rata, tertinggi, terendah, tren, konsistensi]
# tren      = rata-rata selisih antar nilai (positif = naik)
# konsistensi = 100 - std_dev (semakin kecil std, semakin konsisten)
TRAIN_X = np.array([
    # Perlu Peningkatan (label 0)
    [30, 45, 10, -5, 75], [25, 40,  5, -3, 80], [40, 55, 20,  0, 70],
    [35, 50, 15, -8, 65], [20, 35,  5, -2, 85], [45, 60, 25, -6, 60],
    [38, 52, 18, -4, 72], [28, 42,  8, -1, 78],
    # Cukup (label 1)
    [58, 70, 40,  2, 70], [62, 75, 45,  3, 72], [55, 68, 38,  1, 68],
    [60, 72, 42,  0, 74], [65, 78, 48,  4, 66], [53, 67, 35,  2, 71],
    [57, 69, 41,  1, 69], [63, 76, 46,  3, 73],
    # Baik (label 2)
    [75, 88, 60,  5, 80], [78, 90, 62,  6, 82], [72, 85, 58,  4, 78],
    [80, 92, 65,  7, 84], [70, 83, 55,  3, 76], [76, 89, 61,  5, 81],
    [74, 87, 59,  6, 79], [82, 93, 68,  8, 85],
    # Sangat Baik (label 3)
    [90, 100, 78, 8, 90], [93, 100, 82, 9, 92], [88, 98, 75,  7, 88],
    [95, 100, 85,10, 94], [86, 96, 73,  6, 86], [91, 100, 79,  8, 91],
    [94, 100, 83, 9, 93], [87, 97, 74,  7, 87],
])
TRAIN_Y = np.array(
    [0]*8 + [1]*8 + [2]*8 + [3]*8
)

# ── Rekomendasi per level ──────────────────────────────────────────────────
REKOMENDASI = {
    "Sangat Baik": (
        "Luar biasa! Pertahankan prestasi ini dan terus tantang diri "
        "dengan materi yang lebih dalam. Coba bantu teman-teman yang "
        "kesulitan agar pemahamanmu semakin kuat."
    ),
    "Baik": (
        "Kerja bagus! Kamu sudah memahami sebagian besar materi. "
        "Fokus pada topik yang masih kurang dan perkuat dengan latihan "
        "soal tambahan untuk mencapai level Sangat Baik."
    ),
    "Cukup": (
        "Kamu sudah di jalur yang benar. Tingkatkan frekuensi belajar "
        "dan jangan ragu bertanya pada guru saat ada materi yang belum "
        "dipahami. Konsistensi adalah kunci!"
    ),
    "Perlu Peningkatan": (
        "Jangan menyerah! Mulai dari dasar dan pelajari materi secara "
        "bertahap. Diskusikan kesulitanmu dengan guru dan minta bimbingan "
        "tambahan. Setiap langkah kecil adalah kemajuan."
    ),
}

# ── Hitung fitur dari input ────────────────────────────────────────────────
def hitung_fitur(data):
    rata       = float(data.get("rata", 0))
    tertinggi  = float(data.get("tertinggi", rata))
    terendah   = float(data.get("terendah", rata))
    nilai_list = [float(v) for v in data.get("nilai_list", [rata])]

    # Tren: rata-rata selisih antar nilai berurutan
    if len(nilai_list) >= 2:
        selisih = [nilai_list[i+1] - nilai_list[i] for i in range(len(nilai_list)-1)]
        tren    = sum(selisih) / len(selisih)
    else:
        tren = 0.0

    # Konsistensi: 100 - std_dev (nilai 0-100, makin tinggi makin konsisten)
    std         = float(np.std(nilai_list)) if len(nilai_list) > 1 else 0.0
    konsistensi = max(0.0, 100.0 - std)

    return np.array([[rata, tertinggi, terendah, tren, konsistensi]])

# ── Main ───────────────────────────────────────────────────────────────────
def main():
    try:
        raw  = sys.argv[1] if len(sys.argv) > 1 else "{}"
        data = json.loads(raw)
    except Exception:
        data = {}

    fitur = hitung_fitur(data)

    # Training + scaling
    scaler = StandardScaler()
    X_train = scaler.fit_transform(TRAIN_X)
    X_input = scaler.transform(fitur)

    # KNN — k=5, distance-weighted
    model = KNeighborsClassifier(n_neighbors=5, weights="distance", metric="euclidean")
    model.fit(X_train, TRAIN_Y)

    pred_idx  = int(model.predict(X_input)[0])
    proba_arr = model.predict_proba(X_input)[0]
    prediksi  = LABELS[pred_idx]

    # Skor kepercayaan (probabilitas tertinggi * 100)
    score = round(float(proba_arr[pred_idx]) * 100, 1)

    # Probabilitas per label (dibulatkan %)
    probabilitas = {
        label: round(float(p) * 100, 1)
        for label, p in zip(LABELS, proba_arr)
    }

    hasil = {
        "prediksi"    : prediksi,
        "rekomendasi" : REKOMENDASI[prediksi],
        "score"       : score,
        "insights"    : [],
        "probabilitas": probabilitas,
    }

    print(json.dumps(hasil, ensure_ascii=False))

if __name__ == "__main__":
    main()
