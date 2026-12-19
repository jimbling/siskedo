#!/usr/bin/env python3
"""Parser rapor PDF SD (Kurikulum Merdeka) -> JSON.

Pemakaian:
    python3 parse_rapor.py /path/ke/rapor.pdf

Output: JSON ke stdout dengan format:
{
  "meta": {"jumlah_siswa": 9, "jumlah_halaman": 18},
  "siswa": [
    {
      "nama": "...", "nisn": "...", "nis": "...",
      "kelas": "Kelas 1", "tingkat": 1, "fase": "A",
      "semester": "Ganjil", "tahun_ajaran": "2026/2027",
      "nilai": [{"nama_mapel": "...", "nilai": 83, "capaian": "..."}],
      "ekstrakurikuler": [{"nama": "...", "keterangan": "..."}],
      "sakit": 0, "izin": 0, "alpa": 0,
      "catatan_wali_kelas": "...", "kokurikuler_nama": "...",
      "kokurikuler_deskripsi": "...", "tanggal_rapor": "2026-12-18",
      "wali_kelas_nama": "...", "wali_kelas_nip": "...",
      "kepala_sekolah_nama": "...", "kepala_sekolah_nip": "..."
    }
  ]
}

Skrip ini hanya membaca file PDF dan tidak menulis apa pun ke disk.
"""
from __future__ import annotations

import json
import os
import re
import sys
from collections import defaultdict
from typing import Any

MAX_PAGES = 80

BULAN = {
    "januari": 1, "februari": 2, "maret": 3, "april": 4,
    "mei": 5, "juni": 6, "juli": 7, "agustus": 8,
    "september": 9, "oktober": 10, "november": 11, "desember": 12,
}


class ParseError(RuntimeError):
    pass


def clean_text(value: str) -> str:
    value = value.replace("\u00a0", " ")
    value = re.sub(r"[ \t]+", " ", value)
    value = re.sub(r"\s*\n\s*", " ", value)
    return value.strip()


def norm_semester(value: str | None) -> str | None:
    if not value:
        return None
    low = value.strip().lower()
    if low in ("1", "ganjil", "semester 1", "i"):
        return "Ganjil"
    if low in ("2", "genap", "semester 2", "ii"):
        return "Genap"
    return None


def lines_from_words(words: list[dict[str, Any]], tol: float = 2.5) -> list[tuple[float, float, float, list[dict[str, Any]]]]:
    """Kelompokkan kata berdasarkan baris (top). Kembalikan (top, bottom, x_max, words)."""
    buckets: list[list[dict[str, Any]]] = []
    for word in sorted(words, key=lambda w: (round(w["top"], 1), w["x0"])):
        placed = False
        for bucket in buckets:
            if abs(bucket[0]["top"] - word["top"]) <= tol:
                bucket.append(word)
                placed = True
                break
        if not placed:
            buckets.append([word])

    result = []
    for bucket in buckets:
        bucket.sort(key=lambda w: w["x0"])
        top = min(w["top"] for w in bucket)
        bottom = max(w["bottom"] for w in bucket)
        result.append((top, bottom, max(w["x1"] for w in bucket), bucket))
    result.sort(key=lambda item: item[0])
    return result


def line_text(words: list[dict[str, Any]]) -> str:
    return clean_text(" ".join(w["text"] for w in sorted(words, key=lambda x: x["x0"])))


def parse_identity(text: str) -> dict[str, Any]:
    data: dict[str, Any] = {}

    m = re.search(r"Nama Murid\s*:\s*(.+?)\s+Kelas\s*:\s*(Kelas\s*\d+|\d+)", text)
    if m:
        data["nama"] = clean_text(m.group(1))
        kelas_raw = clean_text(m.group(2))
        if kelas_raw.isdigit():
            kelas_raw = f"Kelas {kelas_raw}"
        data["kelas"] = kelas_raw
    else:
        m = re.search(r"Nama Murid\s*:\s*(.+?)(?:\s+Kelas\s*:|$)", text)
        if m:
            data["nama"] = clean_text(m.group(1))

    m = re.search(r"NIS/NISN\s*:\s*(\d*)\s*/\s*(\d+)", text)
    if m:
        data["nis"] = m.group(1) or None
        data["nisn"] = m.group(2) or None

    m = re.search(r"\bFase\s*:\s*([A-Za-z0-9]+)", text)
    if m:
        data["fase"] = m.group(1)

    m = re.search(r"\bSemester\s*:\s*([A-Za-z0-9]+)", text)
    if m:
        data["semester"] = norm_semester(m.group(1)) or m.group(1)

    m = re.search(r"Tahun Ajaran\s*:\s*(\d{4}\s*/\s*\d{4}|\S+)", text)
    if m:
        data["tahun_ajaran"] = re.sub(r"\s*/\s*", "/", m.group(1).strip())

    if "kelas" not in data:
        m = re.search(r"Kelas\s*:\s*(Kelas\s*\d+|\d+)", text)
        if m:
            kelas_raw = clean_text(m.group(1))
            if kelas_raw.isdigit():
                kelas_raw = f"Kelas {kelas_raw}"
            data["kelas"] = kelas_raw
    if "kelas" in data:
        m = re.search(r"(\d+)", str(data["kelas"]))
        if m:
            data["tingkat"] = int(m.group(1))
    return data


def find_word_top(words: list[dict[str, Any]], predicate) -> float | None:
    for word in words:
        if predicate(word):
            return float(word["top"])
    return None


def clean_cell(value: Any) -> str:
    if value is None:
        return ""
    text = str(value).replace("\u00a0", " ")
    text = re.sub(r"\s+", " ", text)

    return text.strip()


def find_table_by_header(page, matcher):
    """Cari tabel pdfplumber yang baris headernya cocok dengan ``matcher``.

    Koordinat kolom tabel rapor dapat berbeda antar kelas/versi PDF, sehingga
    tabel dibaca lewat garis/rect sel PDF, bukan posisi x yang di-hardcode.
    Kembalikan (table, index_baris_header) atau (None, None).
    """
    if page is None:
        return None, None
    try:
        tables = getattr(page, "_rapor_tables_cache", None)
        if tables is None:
            tables = page.extract_tables()
            setattr(page, "_rapor_tables_cache", tables)
    except Exception:  # noqa: BLE001
        return None, None

    for table in tables:
        if not table:
            continue
        for idx, row in enumerate(table):
            cells = [clean_cell(c).lower() for c in (row or [])]
            if matcher(cells):
                return table, idx

    return None, None


def parse_nilai_number(value: Any) -> int | float | None:
    text = clean_cell(value).replace(",", ".")
    m = re.search(r"\d{1,3}(?:\.\d+)?", text)
    if not m:
        return None
    try:
        angka = float(m.group(0))
    except ValueError:
        return None
    if angka.is_integer():
        return int(angka)

    return angka


def parse_nilai_table(table: list[list[Any]], header_idx: int) -> list[dict[str, Any]]:
    rows: list[dict[str, Any]] = []
    for raw_row in table[header_idx + 1:]:
        cells = [clean_cell(c) for c in (raw_row or [])]
        if len(cells) < 4:
            continue
        nomor, nama_mapel, nilai_raw, capaian = cells[0], cells[1], cells[2], cells[3]
        # Lewati baris judul bagian seperti "Mata Pelajaran Wajib/Pilihan".
        if not re.fullmatch(r"\d{1,3}", nomor.strip()):
            continue
        if nama_mapel == "":
            continue

        rows.append({
            "nama_mapel": nama_mapel,
            "nilai": parse_nilai_number(nilai_raw),
            "capaian": capaian or None,
        })

    return rows


def parse_ekstrakurikuler_table(table: list[list[Any]], header_idx: int) -> list[dict[str, Any]]:
    rows: list[dict[str, Any]] = []
    for raw_row in table[header_idx + 1:]:
        cells = [clean_cell(c) for c in (raw_row or [])]
        if len(cells) < 3:
            continue
        nomor, nama, keterangan = cells[0], cells[1], cells[2]
        if not re.fullmatch(r"\d{1,3}", nomor.strip()):
            continue
        if nama == "":
            continue
        rows.append({
            "nama": nama,
            "keterangan": keterangan or None,
        })

    return rows


def parse_nilai_page(page, words: list[dict[str, Any]]) -> list[dict[str, Any]]:
    table, header_idx = find_table_by_header(
        page,
        lambda cells: (
            len(cells) >= 4
            and cells[0] == "no"
            and "mata pelajaran" in cells[1]
            and "nilai" in cells[2]
            and "capaian" in cells[3]
        ),
    )
    if table is not None and header_idx is not None:
        rows = parse_nilai_table(table, header_idx)
        if rows:
            return rows

    return parse_nilai_page_from_words(words)


def parse_nilai_page_from_words(words: list[dict[str, Any]]) -> list[dict[str, Any]]:
    halaman_top = find_word_top(words, lambda w: w["text"].strip().lower() == "halaman")
    batas_bawah = (halaman_top - 12) if halaman_top else 760.0
    header_top = find_word_top(words, lambda w: w["text"].strip().lower() == "nilai")
    batas_atas = (header_top + 18) if header_top else 195.0

    # Beberapa PDF menaruh bagian Kokurikuler/Ekstrakurikuler di bawah tabel
    # nilai pada halaman yang sama. Batasi area tabel agar teks bagian tersebut
    # tidak terbaca sebagai nama mapel/capaian baris terakhir.
    judul_bagian = {"kokurikuler", "ekstrakurikuler", "ketidakhadiran", "catatan"}
    for w in words:
        teks = w["text"].strip().lower()
        if teks in judul_bagian:
            size = float(w.get("size") or 0)
            if size >= 9.75 and batas_atas + 20 < w["top"] < batas_bawah:
                batas_bawah = min(batas_bawah, w["top"] - 6)

    nomor_rows = []
    for w in words:
        if w["x0"] < 85 and re.fullmatch(r"\d{1,2}", w["text"].strip()):
            if batas_atas <= w["top"] <= batas_bawah:
                nomor_rows.append(w)
    nomor_rows.sort(key=lambda w: w["top"])
    if not nomor_rows:
        return []

    rows: list[dict[str, Any]] = []
    for idx, nomor in enumerate(nomor_rows):
        prev_top = nomor_rows[idx - 1]["top"] if idx > 0 else None
        next_top = nomor_rows[idx + 1]["top"] if idx + 1 < len(nomor_rows) else None
        row_start = ((prev_top + nomor["top"]) / 2) if prev_top is not None else max(batas_atas, nomor["top"] - 22)
        row_end = ((nomor["top"] + next_top) / 2) if next_top is not None else batas_bawah

        name_words = [
            w for w in words
            if 78 <= w["x0"] <= 208 and row_start <= w["top"] < row_end
        ]
        nilai_words = [
            w for w in words
            if 208 < w["x0"] <= 252 and row_start <= w["top"] < row_end
            and re.fullmatch(r"\d{1,3}([.,]\d+)?", w["text"].strip().rstrip(",."))
        ]
        capaian_words = [
            w for w in words
            if w["x0"] >= 252 and row_start <= w["top"] < row_end
        ]

        nama_mapel = clean_text(" ".join(line_text(b[3]) for b in lines_from_words(name_words)))
        nilai = None
        if nilai_words:
            raw = nilai_words[0]["text"].strip().rstrip(",.").replace(",", ".")
            try:
                nilai = float(raw)
                if nilai.is_integer():
                    nilai = int(nilai)
            except ValueError:
                nilai = None

        capaian_lines = lines_from_words(capaian_words)
        capaian = clean_text(" ".join(line_text(b[3]) for b in capaian_lines))

        if nama_mapel:
            rows.append({
                "nama_mapel": nama_mapel,
                "nilai": nilai,
                "capaian": capaian or None,
            })

    return rows


def parse_detail_page(page, words: list[dict[str, Any]], text: str) -> dict[str, Any]:
    data: dict[str, Any] = {}

    # --- Kokurikuler ---
    kok_top = find_word_top(words, lambda w: w["text"].strip().lower() == "kokurikuler")
    ekstra_top = find_word_top(words, lambda w: w["text"].strip().lower() == "ekstrakurikuler")
    if kok_top is not None:
        end_y = (ekstra_top - 6) if ekstra_top else kok_top + 150
        kok_words = [w for w in words if kok_top + 8 < w["top"] < end_y and w["x0"] < 560]
        kok_lines = lines_from_words(kok_words)
        paragraph = clean_text(" ".join(line_text(b[3]) for b in kok_lines))
        if paragraph:
            data["kokurikuler_deskripsi"] = paragraph
            m = re.search(r"kegiatan kokurikuler\s+(.+?)(?:\.|$)", paragraph, flags=re.IGNORECASE)
            if m:
                data["kokurikuler_nama"] = clean_text(m.group(1))

    # --- Ekstrakurikuler ---
    ketidakhadiran_top = find_word_top(words, lambda w: w["text"].strip().lower() == "ketidakhadiran")
    ekskul_table, ekskul_header = find_table_by_header(
        page,
        lambda cells: (
            len(cells) >= 3
            and cells[0] == "no"
            and "ekstrakurikuler" in cells[1]
            and "keterangan" in cells[2]
        ),
    )
    if ekskul_table is not None and ekskul_header is not None:
        data["ekstrakurikuler"] = parse_ekstrakurikuler_table(ekskul_table, ekskul_header)
    elif ekstra_top is not None:
        end_y = (ketidakhadiran_top - 4) if ketidakhadiran_top else ekstra_top + 100
        nomor_ekskul = [
            w for w in words
            if w["x0"] < 80 and re.fullmatch(r"\d{1,2}", w["text"].strip())
            and ekstra_top + 5 < w["top"] < end_y
        ]
        nomor_ekskul.sort(key=lambda w: w["top"])
        ekskul: list[dict[str, Any]] = []
        for idx, nomor in enumerate(nomor_ekskul):
            prev_top = nomor_ekskul[idx - 1]["top"] if idx > 0 else None
            next_top = nomor_ekskul[idx + 1]["top"] if idx + 1 < len(nomor_ekskul) else None
            row_start = ((prev_top + nomor["top"]) / 2) if prev_top is not None else ekstra_top + 6
            row_end = ((nomor["top"] + next_top) / 2) if next_top is not None else end_y

            nama_words = [w for w in words if 76 <= w["x0"] < 220 and row_start <= w["top"] < row_end]
            ket_words = [w for w in words if w["x0"] >= 220 and row_start - 2 <= w["top"] < row_end]
            nama = clean_text(" ".join(line_text(b[3]) for b in lines_from_words(nama_words)))
            keterangan = clean_text(" ".join(line_text(b[3]) for b in lines_from_words(ket_words)))
            if nama:
                ekskul.append({"nama": nama, "keterangan": keterangan or None})
        data["ekstrakurikuler"] = ekskul

    # --- Ketidakhadiran ---
    for key, label in (("sakit", "Sakit"), ("izin", "Izin"), ("alpa", "Tanpa Keterangan")):
        m = re.search(rf"{label}\s*:\s*(\d+)\s*hari", text)
        data[key] = int(m.group(1)) if m else 0

    # --- Catatan Wali Kelas ---
    tanggapan_top = find_word_top(words, lambda w: w["text"].strip().lower() == "tanggapan")
    catatan_table, catatan_header = find_table_by_header(
        page,
        lambda cells: len(cells) >= 1 and "catatan wali kelas" in cells[0],
    )
    if catatan_table is not None and catatan_header is not None:
        parts: list[str] = []
        for raw_row in catatan_table[catatan_header + 1:]:
            teks = clean_text(" ".join(clean_cell(c) for c in (raw_row or []) if clean_cell(c)))
            if teks:
                parts.append(teks)
        catatan = clean_text(" ".join(parts))
        if catatan:
            data["catatan_wali_kelas"] = catatan
    elif ketidakhadiran_top is not None:
        catatan_end = (tanggapan_top - 4) if tanggapan_top else ketidakhadiran_top + 120
        catatan_words = [
            w for w in words
            if w["x0"] >= 205 and ketidakhadiran_top + 8 < w["top"] < catatan_end
        ]
        catatan_lines = lines_from_words(catatan_words)
        catatan = clean_text(" ".join(line_text(b[3]) for b in catatan_lines))
        if catatan:
            data["catatan_wali_kelas"] = catatan

    # --- Tanggal rapor ---
    m = re.search(
        r"(?:Pengasih|[\w\s]+?),\s*(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})",
        text,
    )
    if m:
        bulan = BULAN.get(m.group(2).lower())
        if bulan:
            data["tanggal_rapor"] = f"{int(m.group(3)):04d}-{bulan:02d}-{int(m.group(1)):02d}"

    # --- Wali kelas & kepala sekolah ---
    halaman_top = find_word_top(words, lambda w: w["text"].strip().lower() == "halaman")
    footer_y = (halaman_top - 12) if halaman_top else page.height

    wali_candidates = [
        w for w in words
        if w["text"].strip().lower() == "wali" and w["x0"] >= 300 and w["top"] < footer_y
    ]
    wali_label_top = max(wali_candidates, key=lambda w: w["top"])["top"] if wali_candidates else None
    if wali_label_top is not None:
        lines = lines_from_words([
            w for w in words
            if 330 <= w["x0"] <= page.width and wali_label_top + 12 < w["top"] < footer_y
        ])
        nama_lines, nip_digits = [], None
        for b in lines:
            txt = line_text(b[3])
            if txt.upper().startswith("NIP"):
                digits = re.sub(r"\D", "", txt)
                if digits:
                    nip_digits = digits
                continue
            if nip_digits is None and not re.fullmatch(r"[.\s]+", txt):
                nama_lines.append(txt)
        if nama_lines:
            data["wali_kelas_nama"] = clean_text(" ".join(nama_lines))
        if nip_digits:
            data["wali_kelas_nip"] = nip_digits

    kepala_candidates = [
        w for w in words
        if w["text"].strip().lower() == "kepala" and 150 <= w["x0"] <= 350 and w["top"] < footer_y
    ]
    kepala_label_top = max(kepala_candidates, key=lambda w: w["top"])["top"] if kepala_candidates else None
    if kepala_label_top is not None:
        lines = lines_from_words([
            w for w in words
            if 180 <= w["x0"] <= 350 and kepala_label_top + 12 < w["top"] < footer_y
        ])
        nama_lines, nip_digits = [], None
        for b in lines:
            txt = line_text(b[3])
            if txt.upper().startswith("NIP"):
                digits = re.sub(r"\D", "", txt)
                if digits:
                    nip_digits = digits
                continue
            if nip_digits is None and not re.fullmatch(r"[.\s]+", txt):
                nama_lines.append(txt)
        if nama_lines:
            data["kepala_sekolah_nama"] = clean_text(" ".join(nama_lines))
        if nip_digits:
            data["kepala_sekolah_nip"] = nip_digits

    return data


def parse_pdf(path: str) -> dict[str, Any]:
    import pdfplumber

    if not os.path.isfile(path):
        raise ParseError("Berkas PDF tidak ditemukan.")
    if os.path.getsize(path) > 20 * 1024 * 1024:
        raise ParseError("Ukuran berkas PDF terlalu besar (maksimal 20 MB).")

    records: dict[str, dict[str, Any]] = {}
    order: list[str] = []

    with pdfplumber.open(path) as pdf:
        jumlah_halaman = len(pdf.pages)
        if jumlah_halaman == 0:
            raise ParseError("Berkas PDF tidak memiliki halaman.")
        if jumlah_halaman > MAX_PAGES:
            raise ParseError(f"Jumlah halaman PDF melebihi batas ({MAX_PAGES} halaman).")

        for page in pdf.pages:
            words = [
                w for w in page.extract_words(extra_attrs=["size"])
                if -2 <= w["x0"] <= page.width + 2 and w["top"] >= 0
            ]
            if not words:
                continue

            page_lines = lines_from_words(words)
            text = "\n".join(line_text(b[3]) for b in page_lines)
            lower = text.lower()
            is_nilai = "nilai akhir" in lower or "laporan hasil belajar" in lower
            is_detail = "kokurikuler" in lower or "catatan wali kelas" in lower
            if not (is_nilai or is_detail):
                continue

            identity_text = "\n".join(
                line_text(b[3]) for b in lines_from_words([w for w in words if w["top"] < 130])
            )
            identity = parse_identity(identity_text)
            nisn = identity.get("nisn")
            if not nisn:
                raise ParseError("NISN tidak ditemukan pada salah satu halaman rapor.")

            key = str(nisn)
            if key not in records:
                records[key] = {
                    "nama": identity.get("nama"),
                    "nisn": key,
                    "nis": identity.get("nis"),
                    "kelas": identity.get("kelas"),
                    "tingkat": identity.get("tingkat"),
                    "fase": identity.get("fase"),
                    "semester": identity.get("semester"),
                    "tahun_ajaran": identity.get("tahun_ajaran"),
                    "nilai": [],
                    "ekstrakurikuler": [],
                    "sakit": 0,
                    "izin": 0,
                    "alpa": 0,
                    "catatan_wali_kelas": None,
                    "kokurikuler_nama": None,
                    "kokurikuler_deskripsi": None,
                    "tanggal_rapor": None,
                }
                order.append(key)
            else:
                for field in ("nama", "nis", "kelas", "tingkat", "fase", "semester", "tahun_ajaran"):
                    if not records[key].get(field) and identity.get(field):
                        records[key][field] = identity[field]

            if is_nilai:
                nilai = parse_nilai_page(page, words)
                if nilai:
                    records[key]["nilai"] = nilai
            if is_detail:
                detail = parse_detail_page(page, words, text)
                for field, value in detail.items():
                    if field == "ekstrakurikuler":
                        records[key]["ekstrakurikuler"] = value
                    elif value not in (None, "", 0) or field in ("sakit", "izin", "alpa"):
                        records[key][field] = value

    siswa = [records[k] for k in order]
    for item in siswa:
        if not item.get("nilai"):
            raise ParseError(f"Data nilai untuk {item.get('nama') or 'siswa'} tidak terbaca dari PDF.")

    return {
        "meta": {
            "jumlah_siswa": len(siswa),
            "jumlah_halaman": jumlah_halaman,
            "sumber": "pdf",
        },
        "siswa": siswa,
    }


def main() -> int:
    if len(sys.argv) != 2:
        print("Pemakaian: parse_rapor.py <berkas.pdf>", file=sys.stderr)
        return 2

    path = sys.argv[1]
    if not path.lower().endswith(".pdf"):
        print("Berkas harus berformat PDF.", file=sys.stderr)
        return 2

    try:
        result = parse_pdf(path)
    except ParseError as exc:
        print(str(exc), file=sys.stderr)
        return 1
    except Exception as exc:  # noqa: BLE001
        print(f"Gagal membaca PDF: {exc}", file=sys.stderr)
        return 1

    json.dump(result, sys.stdout, ensure_ascii=False)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
