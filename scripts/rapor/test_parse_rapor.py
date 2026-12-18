import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(__file__))

import parse_rapor  # noqa: E402


def word(text, x0, top, size=9.0, width=None):
    width = width if width is not None else max(4.0, len(text) * 4.5)
    return {
        "text": text,
        "x0": x0,
        "x1": x0 + width,
        "top": top,
        "bottom": top + size,
        "size": size,
        "width": width,
        "height": size,
    }


class ParseNilaiPageTest(unittest.TestCase):
    def test_judul_kokurikuler_di_bawah_tabel_tidak_mencemari_nama_mapel(self):
        words = [
            word("No", 59.5, 182.5, 10),
            word("Mata", 103.5, 182.5, 10),
            word("Pelajaran", 132.0, 182.5, 10),
            word("Nilai", 200.3, 182.5, 10),
            word("Akhir", 226.3, 182.5, 10),
            word("Capaian", 344.8, 182.5, 10),
            word("Kompetensi", 388.6, 182.5, 10),
            word("Halaman", 488.6, 815.4, 9),

            # Baris 1: Bahasa Jawa
            word("7", 68.3, 583.3),
            word("Bahasa", 87.9, 580.5),
            word("Jawa", 120.2, 580.5),
            word("80", 221.6, 583.3),
            word("Capaian", 257.9, 586.2),
            word("baik.", 320.0, 586.2),

            # Bagian Kokurikuler pada halaman yang sama, di bawah tabel.
            word("Kokurikuler", 268.1, 643.1, 10),
            word("Pada", 65.2, 669.8),
            word("semester", 87.7, 669.8),
            word("ini,", 128.1, 669.8),
            word("ananda", 142.9, 669.8),
            word("menunjukkan", 175.7, 669.8),
            word("kegiatan", 97.5, 679.7),
            word("kokurikuler", 135.3, 679.7),
        ]

        rows = parse_rapor.parse_nilai_page(None, words)

        self.assertEqual(1, len(rows))
        self.assertEqual("Bahasa Jawa", rows[0]["nama_mapel"])
        self.assertEqual(80, rows[0]["nilai"])
        self.assertEqual("Capaian baik.", rows[0]["capaian"])

    def test_bagian_ekstrakurikuler_di_bawah_tabel_juga_memotong_area(self):
        words = [
            word("No", 59.5, 182.5, 10),
            word("Nilai", 200.3, 182.5, 10),
            word("Halaman", 488.6, 815.4, 9),
            word("1", 68.3, 241.1),
            word("Matematika", 87.9, 232.5),
            word("89", 221.6, 241.1),
            word("Baik", 257.9, 248.8),
            word("Ekstrakurikuler", 111.1, 400.0, 10),
            word("Pramuka", 87.9, 430.0),
        ]

        rows = parse_rapor.parse_nilai_page(None, words)

        self.assertEqual(1, len(rows))
        self.assertEqual("Matematika", rows[0]["nama_mapel"])
        self.assertEqual(89, rows[0]["nilai"])


if __name__ == "__main__":
    unittest.main()
