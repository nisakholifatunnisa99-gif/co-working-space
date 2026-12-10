--
-- PostgreSQL database dump
--

\restrict ovJxM4ffoZbmvuaaRsHDjCuPddvN1aKd4HpYBitkNaJpf6XNW1vdtUUtabbKQoR

-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: aturan_poin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.aturan_poin (
    id_aturan_poin bigint NOT NULL,
    versi integer NOT NULL,
    nominal_per_poin bigint DEFAULT 10000 NOT NULL,
    poin_diperoleh integer DEFAULT 1 NOT NULL,
    nilai_rupiah_per_poin bigint DEFAULT 100 NOT NULL,
    minimal_tukar_poin integer DEFAULT 10 NOT NULL,
    maksimal_persen_potong integer DEFAULT 30 NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_aturan_poin_positif CHECK (((nominal_per_poin > 0) AND (poin_diperoleh > 0) AND (nilai_rupiah_per_poin > 0) AND (minimal_tukar_poin >= 0) AND ((maksimal_persen_potong >= 0) AND (maksimal_persen_potong <= 100))))
);


--
-- Name: TABLE aturan_poin; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.aturan_poin IS 'Konfigurasi berversi untuk rumus perolehan & penukaran poin';


--
-- Name: aturan_poin_id_aturan_poin_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.aturan_poin ALTER COLUMN id_aturan_poin ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.aturan_poin_id_aturan_poin_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: check_in_out; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.check_in_out (
    id_checkin bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    waktu_check_in timestamp with time zone NOT NULL,
    waktu_check_out timestamp with time zone,
    id_kasir_check_in bigint NOT NULL,
    id_kasir_check_out bigint,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_checkin_interval CHECK (((waktu_check_out IS NULL) OR (waktu_check_out >= waktu_check_in)))
);


--
-- Name: TABLE check_in_out; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.check_in_out IS 'Pencatatan waktu check-in & check-out aktual tamu oleh kasir';


--
-- Name: check_in_out_id_checkin_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.check_in_out ALTER COLUMN id_checkin ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.check_in_out_id_checkin_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: detail_paket_menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_paket_menu (
    id_detail_paket bigint NOT NULL,
    id_paket_menu bigint NOT NULL,
    id_menu bigint NOT NULL,
    jumlah integer DEFAULT 1 NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_detail_paket_jumlah CHECK ((jumlah > 0))
);


--
-- Name: TABLE detail_paket_menu; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.detail_paket_menu IS 'Rincian item menu beserta jumlah yang termasuk di dalam setiap paket_menu';


--
-- Name: detail_paket_menu_id_detail_paket_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.detail_paket_menu ALTER COLUMN id_detail_paket ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.detail_paket_menu_id_detail_paket_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: detail_transaksi_kursi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_transaksi_kursi (
    id_detail_kursi bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    id_kursi bigint NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE detail_transaksi_kursi; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.detail_transaksi_kursi IS 'Penguncian kursi spesifik pada setiap transaksi ruang shared';


--
-- Name: detail_transaksi_kursi_id_detail_kursi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.detail_transaksi_kursi ALTER COLUMN id_detail_kursi ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.detail_transaksi_kursi_id_detail_kursi_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: detail_transaksi_menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.detail_transaksi_menu (
    id_detail_menu bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    id_menu bigint,
    id_paket_menu bigint,
    id_bonus bigint,
    nama_item_saat_pesan character varying(150) NOT NULL,
    jumlah integer NOT NULL,
    jumlah_gratis integer DEFAULT 0 NOT NULL,
    harga_satuan_saat_pesan bigint NOT NULL,
    subtotal bigint NOT NULL,
    status_penyajian character varying(20) DEFAULT 'menunggu'::character varying NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_detail_menu_harga CHECK (((harga_satuan_saat_pesan >= 0) AND (subtotal >= 0))),
    CONSTRAINT chk_detail_menu_item CHECK ((((id_menu IS NOT NULL) AND (id_paket_menu IS NULL)) OR ((id_menu IS NULL) AND (id_paket_menu IS NOT NULL)) OR ((id_menu IS NULL) AND (id_paket_menu IS NULL) AND (id_bonus IS NOT NULL)))),
    CONSTRAINT chk_detail_menu_jumlah CHECK (((jumlah > 0) AND (jumlah_gratis >= 0) AND (jumlah_gratis <= jumlah))),
    CONSTRAINT chk_detail_menu_penyajian CHECK (((status_penyajian)::text = ANY ((ARRAY['menunggu'::character varying, 'diproses'::character varying, 'disajikan'::character varying, 'dibatalkan'::character varying])::text[])))
);


--
-- Name: TABLE detail_transaksi_menu; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.detail_transaksi_menu IS 'Item F&B (menu satuan, paket combo, atau bonus ruang) beserta snapshot harga dan kuota gratis';


--
-- Name: detail_transaksi_menu_id_detail_menu_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.detail_transaksi_menu ALTER COLUMN id_detail_menu ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.detail_transaksi_menu_id_detail_menu_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: faq; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.faq (
    id_faq bigint NOT NULL,
    nama_faq character varying(200) NOT NULL,
    deskripsi text NOT NULL,
    urutan integer DEFAULT 0 NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE faq; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.faq IS 'Daftar pertanyaan yang sering diajukan (FAQ) untuk halaman publik';


--
-- Name: faq_id_faq_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.faq ALTER COLUMN id_faq ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.faq_id_faq_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: fasilitas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fasilitas (
    id_fasilitas bigint NOT NULL,
    nama_fasilitas character varying(100) NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE fasilitas; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.fasilitas IS 'Master nama fasilitas ruangan';


--
-- Name: fasilitas_id_fasilitas_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.fasilitas ALTER COLUMN id_fasilitas ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.fasilitas_id_fasilitas_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: jam_operasional_ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jam_operasional_ruangan (
    id_jam_operasional bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    hari_dalam_minggu smallint NOT NULL,
    jam_buka time without time zone NOT NULL,
    jam_tutup time without time zone NOT NULL,
    status_buka boolean DEFAULT true NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_hari_dalam_minggu CHECK (((hari_dalam_minggu >= 0) AND (hari_dalam_minggu <= 6))),
    CONSTRAINT chk_jam_buka_tutup CHECK ((jam_tutup > jam_buka))
);


--
-- Name: TABLE jam_operasional_ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.jam_operasional_ruangan IS 'Jadwal jam buka dan tutup operasional tiap ruangan per hari';


--
-- Name: jam_operasional_ruangan_id_jam_operasional_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.jam_operasional_ruangan ALTER COLUMN id_jam_operasional ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.jam_operasional_ruangan_id_jam_operasional_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: kategori_menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kategori_menu (
    id_kategori bigint NOT NULL,
    nama_kategori character varying(100) NOT NULL,
    slug character varying(120) NOT NULL,
    urutan integer DEFAULT 0 NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    dihapus_pada timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE kategori_menu; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.kategori_menu IS 'Kategori menu cafe (kopi, non-kopi, makanan)';


--
-- Name: kategori_menu_id_kategori_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.kategori_menu ALTER COLUMN id_kategori ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.kategori_menu_id_kategori_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: kode_otp; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kode_otp (
    id_otp bigint NOT NULL,
    id_pengguna bigint NOT NULL,
    tujuan character varying(30) DEFAULT 'reset_password'::character varying NOT NULL,
    kode_otp_hash character varying(255) NOT NULL,
    percobaan_gagal integer DEFAULT 0 NOT NULL,
    maks_percobaan integer DEFAULT 5 NOT NULL,
    waktu_kedaluwarsa timestamp with time zone NOT NULL,
    waktu_digunakan timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_otp_percobaan CHECK (((percobaan_gagal >= 0) AND (maks_percobaan > 0))),
    CONSTRAINT chk_otp_tujuan CHECK (((tujuan)::text = ANY ((ARRAY['reset_password'::character varying, 'verifikasi_email'::character varying])::text[])))
);


--
-- Name: TABLE kode_otp; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.kode_otp IS 'Kode OTP 6-digit tersandi (hash) untuk reset password via email & verifikasi';


--
-- Name: kode_otp_id_otp_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.kode_otp ALTER COLUMN id_otp ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.kode_otp_id_otp_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: kursi_ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kursi_ruangan (
    id_kursi bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    kode_kursi character varying(15) NOT NULL,
    zona_meja character varying(50),
    keterangan character varying(255),
    status_aktif boolean DEFAULT true NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE kursi_ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.kursi_ruangan IS 'Master kursi permanen per ruangan beserta status aktif kursi rusak/tersedia';


--
-- Name: kursi_ruangan_id_kursi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.kursi_ruangan ALTER COLUMN id_kursi ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.kursi_ruangan_id_kursi_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: log_audit; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.log_audit (
    id_log_audit bigint NOT NULL,
    id_pelaku bigint,
    aksi character varying(80) NOT NULL,
    modul character varying(50) NOT NULL,
    tabel_target character varying(100),
    id_target bigint,
    nilai_lama jsonb,
    nilai_baru jsonb,
    alamat_ip inet,
    waktu_kejadian timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE log_audit; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.log_audit IS 'Jejak audit aktivitas sistem append-only';


--
-- Name: log_audit_id_log_audit_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.log_audit ALTER COLUMN id_log_audit ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.log_audit_id_log_audit_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: log_webhook_pembayaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.log_webhook_pembayaran (
    id_webhook bigint NOT NULL,
    id_pembayaran bigint,
    kunci_kejadian character varying(150) NOT NULL,
    isi_payload_tersaring jsonb NOT NULL,
    tanda_tangan_valid boolean DEFAULT false NOT NULL,
    status_proses character varying(20) DEFAULT 'diterima'::character varying NOT NULL,
    pesan_error text,
    waktu_diterima timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_webhook_status CHECK (((status_proses)::text = ANY ((ARRAY['diterima'::character varying, 'diproses'::character varying, 'gagal'::character varying, 'diabaikan'::character varying])::text[])))
);


--
-- Name: TABLE log_webhook_pembayaran; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.log_webhook_pembayaran IS 'Catatan mentah webhook Midtrans & status validasi signature SHA-512';


--
-- Name: log_webhook_pembayaran_id_webhook_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.log_webhook_pembayaran ALTER COLUMN id_webhook ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.log_webhook_pembayaran_id_webhook_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu (
    id_menu bigint NOT NULL,
    id_kategori bigint NOT NULL,
    nama_menu character varying(150) NOT NULL,
    slug character varying(170) NOT NULL,
    deskripsi text,
    foto_menu character varying(255),
    harga bigint NOT NULL,
    harga_promo bigint,
    status_tersedia boolean DEFAULT true NOT NULL,
    tampil_beranda boolean DEFAULT false NOT NULL,
    status_persetujuan character varying(20) DEFAULT 'disetujui'::character varying NOT NULL,
    alasan_penolakan character varying(255),
    id_pengaju bigint,
    label_menu jsonb,
    versi integer DEFAULT 1 NOT NULL,
    dihapus_pada timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_menu_harga CHECK (((harga >= 0) AND ((harga_promo IS NULL) OR ((harga_promo >= 0) AND (harga_promo <= harga))))),
    CONSTRAINT chk_menu_persetujuan CHECK (((status_persetujuan)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[]))),
    CONSTRAINT chk_menu_tersedia_disetujui CHECK (((NOT status_tersedia) OR ((status_persetujuan)::text = 'disetujui'::text)))
);


--
-- Name: TABLE menu; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.menu IS 'Katalog menu F&B beserta status ketersediaan, harga promo, dan persetujuan Owner';


--
-- Name: menu_bonus_ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.menu_bonus_ruangan (
    id_bonus bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    id_menu bigint NOT NULL,
    jumlah_bonus integer DEFAULT 1 NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_jumlah_bonus CHECK ((jumlah_bonus >= 0))
);


--
-- Name: TABLE menu_bonus_ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.menu_bonus_ruangan IS 'Daftar menu gratis bawaan paket ruangan';


--
-- Name: menu_bonus_ruangan_id_bonus_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.menu_bonus_ruangan ALTER COLUMN id_bonus ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.menu_bonus_ruangan_id_bonus_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: menu_id_menu_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.menu ALTER COLUMN id_menu ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.menu_id_menu_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: mutasi_poin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.mutasi_poin (
    id_mutasi bigint NOT NULL,
    id_poin bigint NOT NULL,
    id_transaksi bigint,
    kunci_kejadian character varying(150) NOT NULL,
    perubahan_poin integer NOT NULL,
    jenis_mutasi character varying(25) NOT NULL,
    versi_aturan integer DEFAULT 1 NOT NULL,
    keterangan character varying(255) NOT NULL,
    id_pelaku bigint,
    waktu_kejadian timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_mutasi_poin_jenis CHECK (((jenis_mutasi)::text = ANY ((ARRAY['dapat'::character varying, 'tukar'::character varying, 'kembali_poin'::character varying, 'penarikan_refund'::character varying, 'penyesuaian'::character varying])::text[])))
);


--
-- Name: TABLE mutasi_poin; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.mutasi_poin IS 'Ledger mutasi poin append-only (dapat, tukar, kembali, penarikan refund)';


--
-- Name: mutasi_poin_id_mutasi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.mutasi_poin ALTER COLUMN id_mutasi ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.mutasi_poin_id_mutasi_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: paket_menu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.paket_menu (
    id_paket_menu bigint NOT NULL,
    id_kategori bigint NOT NULL,
    nama_paket character varying(150) NOT NULL,
    slug character varying(170) NOT NULL,
    deskripsi text,
    foto_paket character varying(255),
    harga bigint NOT NULL,
    harga_promo bigint,
    status_tersedia boolean DEFAULT true NOT NULL,
    tampil_beranda boolean DEFAULT false NOT NULL,
    status_persetujuan character varying(20) DEFAULT 'disetujui'::character varying NOT NULL,
    alasan_penolakan character varying(255),
    id_pengaju bigint,
    versi integer DEFAULT 1 NOT NULL,
    dihapus_pada timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_paket_menu_harga CHECK (((harga >= 0) AND ((harga_promo IS NULL) OR ((harga_promo >= 0) AND (harga_promo <= harga))))),
    CONSTRAINT chk_paket_menu_persetujuan CHECK (((status_persetujuan)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[]))),
    CONSTRAINT chk_paket_menu_tersedia_disetujui CHECK (((NOT status_tersedia) OR ((status_persetujuan)::text = 'disetujui'::text)))
);


--
-- Name: TABLE paket_menu; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.paket_menu IS 'Paket combo/bundling menu cafe berbayar dengan persetujuan Owner';


--
-- Name: paket_menu_id_paket_menu_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.paket_menu ALTER COLUMN id_paket_menu ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.paket_menu_id_paket_menu_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pembayaran (
    id_pembayaran bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    kode_order character varying(64) NOT NULL,
    penyedia_pembayaran character varying(20) DEFAULT 'midtrans'::character varying NOT NULL,
    referensi_penyedia character varying(100),
    token_snap character varying(255),
    metode_pembayaran character varying(30),
    no_rekening_pengirim character varying(60),
    jumlah_dibayar bigint NOT NULL,
    mata_uang character(3) DEFAULT 'IDR'::bpchar NOT NULL,
    status_pembayaran character varying(25) DEFAULT 'menunggu'::character varying NOT NULL,
    waktu_bayar timestamp with time zone,
    batas_waktu_bayar timestamp with time zone,
    kunci_idempoten character varying(100) NOT NULL,
    id_pencatat bigint,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_pembayaran_jumlah CHECK ((jumlah_dibayar >= 0)),
    CONSTRAINT chk_pembayaran_penyedia CHECK (((penyedia_pembayaran)::text = ANY ((ARRAY['midtrans'::character varying, 'offline'::character varying, 'internal'::character varying])::text[]))),
    CONSTRAINT chk_pembayaran_status CHECK (((status_pembayaran)::text = ANY ((ARRAY['menunggu'::character varying, 'lunas'::character varying, 'gagal'::character varying, 'dibatalkan'::character varying, 'kedaluwarsa'::character varying, 'refund_sebagian'::character varying, 'refund_penuh'::character varying])::text[])))
);


--
-- Name: TABLE pembayaran; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.pembayaran IS 'Data pembayaran Midtrans maupun offline kasir dengan kunci idempoten';


--
-- Name: pembayaran_id_pembayaran_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.pembayaran ALTER COLUMN id_pembayaran ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pembayaran_id_pembayaran_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pengaturan_sistem; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengaturan_sistem (
    id_pengaturan bigint NOT NULL,
    kunci_pengaturan character varying(100) NOT NULL,
    nilai_pengaturan jsonb NOT NULL,
    versi integer DEFAULT 1 NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE pengaturan_sistem; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.pengaturan_sistem IS 'Konfigurasi global sistem (durasi hold, potongan refund, pajak, maks reschedule 2x, dll.)';


--
-- Name: pengaturan_sistem_id_pengaturan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.pengaturan_sistem ALTER COLUMN id_pengaturan ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pengaturan_sistem_id_pengaturan_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pengecualian_jadwal_ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengecualian_jadwal_ruangan (
    id_pengecualian bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    waktu_mulai timestamp with time zone NOT NULL,
    waktu_selesai timestamp with time zone NOT NULL,
    jenis_blokir character varying(20) DEFAULT 'maintenance'::character varying NOT NULL,
    alasan character varying(255) NOT NULL,
    id_pembuat bigint,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_pengecualian_interval CHECK ((waktu_selesai > waktu_mulai)),
    CONSTRAINT chk_pengecualian_jenis CHECK (((jenis_blokir)::text = ANY ((ARRAY['maintenance'::character varying, 'blackout'::character varying, 'libur'::character varying])::text[])))
);


--
-- Name: TABLE pengecualian_jadwal_ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.pengecualian_jadwal_ruangan IS 'Pemblokiran slot jadwal ruangan untuk maintenance, blackout, atau hari libur';


--
-- Name: pengecualian_jadwal_ruangan_id_pengecualian_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.pengecualian_jadwal_ruangan ALTER COLUMN id_pengecualian ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pengecualian_jadwal_ruangan_id_pengecualian_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pengecualian_pembayaran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengecualian_pembayaran (
    id_pengecualian_bayar bigint NOT NULL,
    id_pembayaran bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    jenis_masalah character varying(30) NOT NULL,
    status_penanganan character varying(20) DEFAULT 'terbuka'::character varying NOT NULL,
    catatan text,
    id_penanggung_jawab bigint,
    waktu_selesai timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_pengecualian_bayar_jenis CHECK (((jenis_masalah)::text = ANY ((ARRAY['bayar_terlambat'::character varying, 'selisih_nominal'::character varying, 'kelebihan_refund'::character varying])::text[]))),
    CONSTRAINT chk_pengecualian_bayar_status CHECK (((status_penanganan)::text = ANY ((ARRAY['terbuka'::character varying, 'selesai'::character varying])::text[])))
);


--
-- Name: TABLE pengecualian_pembayaran; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.pengecualian_pembayaran IS 'Antrean kasus pembayaran terlambat (late payment) atau selisih nominal';


--
-- Name: pengecualian_pembayaran_id_pengecualian_bayar_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.pengecualian_pembayaran ALTER COLUMN id_pengecualian_bayar ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pengecualian_pembayaran_id_pengecualian_bayar_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: pengguna; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengguna (
    id_pengguna bigint NOT NULL,
    nama character varying(150) NOT NULL,
    email character varying(255) NOT NULL,
    no_hp character varying(30),
    kata_sandi character varying(255) NOT NULL,
    peran character varying(30) DEFAULT 'pelanggan'::character varying NOT NULL,
    status_aktif boolean DEFAULT true NOT NULL,
    status_persetujuan character varying(20) DEFAULT 'disetujui'::character varying NOT NULL,
    id_pengaju bigint,
    alasan_penolakan character varying(255),
    email_terverifikasi_pada timestamp with time zone,
    token_ingat_saya character varying(100),
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_pengguna_aktif_disetujui CHECK (((NOT status_aktif) OR ((status_persetujuan)::text = 'disetujui'::text))),
    CONSTRAINT chk_pengguna_peran CHECK (((peran)::text = ANY ((ARRAY['pelanggan'::character varying, 'kasir'::character varying, 'admin'::character varying, 'finance'::character varying, 'owner'::character varying, 'superadmin'::character varying])::text[]))),
    CONSTRAINT chk_pengguna_persetujuan CHECK (((status_persetujuan)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[])))
);


--
-- Name: TABLE pengguna; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.pengguna IS 'Data seluruh akun pengguna (pelanggan & staf internal) dengan persetujuan dan status aktif';


--
-- Name: pengguna_id_pengguna_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.pengguna ALTER COLUMN id_pengguna ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.pengguna_id_pengguna_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: permintaan_persetujuan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permintaan_persetujuan (
    id_persetujuan bigint NOT NULL,
    jenis_aksi character varying(40) NOT NULL,
    tabel_target character varying(100) NOT NULL,
    id_target bigint,
    data_usulan jsonb NOT NULL,
    versi_data integer DEFAULT 1 NOT NULL,
    status_persetujuan character varying(20) DEFAULT 'menunggu'::character varying NOT NULL,
    alasan_pengajuan character varying(255) NOT NULL,
    catatan_keputusan character varying(255),
    id_pengaju bigint NOT NULL,
    id_pemeriksa bigint,
    waktu_diputuskan timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_persetujuan_aksi CHECK (((jenis_aksi)::text = ANY ((ARRAY['ruangan_baru'::character varying, 'menu_baru'::character varying, 'paket_menu_baru'::character varying, 'akun_baru'::character varying, 'ubah_tarif'::character varying, 'ubah_harga_menu'::character varying, 'ubah_harga_paket'::character varying, 'ubah_peran'::character varying, 'ubah_pengaturan'::character varying, 'ubah_aturan_poin'::character varying, 'penyesuaian_poin'::character varying, 'refund'::character varying])::text[]))),
    CONSTRAINT chk_persetujuan_maker_checker CHECK (((id_pemeriksa IS NULL) OR (id_pemeriksa <> id_pengaju))),
    CONSTRAINT chk_persetujuan_status CHECK (((status_persetujuan)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[])))
);


--
-- Name: TABLE permintaan_persetujuan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.permintaan_persetujuan IS 'Antrean persetujuan Owner/Finance untuk data baru dan perubahan sensitif';


--
-- Name: permintaan_persetujuan_id_persetujuan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.permintaan_persetujuan ALTER COLUMN id_persetujuan ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.permintaan_persetujuan_id_persetujuan_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: poin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.poin (
    id_poin bigint NOT NULL,
    id_pengguna bigint NOT NULL,
    total_poin integer DEFAULT 0 NOT NULL,
    poin_hutang integer DEFAULT 0 NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_poin_nonnegatif CHECK (((total_poin >= 0) AND (poin_hutang >= 0)))
);


--
-- Name: TABLE poin; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.poin IS 'Saldo poin loyalitas aktif pelanggan beserta poin hutang anti saldo minus';


--
-- Name: poin_id_poin_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.poin ALTER COLUMN id_poin ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.poin_id_poin_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: refund; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.refund (
    id_refund bigint NOT NULL,
    kode_refund character varying(64) NOT NULL,
    id_transaksi bigint NOT NULL,
    id_pembayaran bigint NOT NULL,
    id_pengaju bigint NOT NULL,
    id_pemeriksa bigint,
    metode_refund character varying(20) DEFAULT 'transfer'::character varying NOT NULL,
    no_rekening_tujuan character varying(80),
    alasan_refund character varying(255) NOT NULL,
    nominal_kotor bigint NOT NULL,
    potongan_admin bigint DEFAULT 0 NOT NULL,
    total_dana_refund bigint NOT NULL,
    poin_dikembalikan integer DEFAULT 0 NOT NULL,
    poin_ditarik integer DEFAULT 0 NOT NULL,
    status_refund character varying(25) DEFAULT 'diajukan'::character varying NOT NULL,
    alasan_ditolak character varying(255),
    catatan_keputusan character varying(255),
    referensi_refund_gateway character varying(100),
    bukti_transfer_path character varying(255),
    waktu_diajukan timestamp with time zone DEFAULT now() NOT NULL,
    waktu_diputuskan timestamp with time zone,
    waktu_selesai timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_refund_maker_checker CHECK (((id_pemeriksa IS NULL) OR (id_pemeriksa <> id_pengaju))),
    CONSTRAINT chk_refund_metode CHECK (((metode_refund)::text = ANY ((ARRAY['midtrans_api'::character varying, 'transfer'::character varying, 'tunai'::character varying])::text[]))),
    CONSTRAINT chk_refund_nominal CHECK (((nominal_kotor > 0) AND (potongan_admin >= 0) AND (total_dana_refund >= 0) AND (total_dana_refund <= nominal_kotor) AND (poin_dikembalikan >= 0) AND (poin_ditarik >= 0))),
    CONSTRAINT chk_refund_status CHECK (((status_refund)::text = ANY ((ARRAY['diajukan'::character varying, 'disetujui'::character varying, 'ditolak'::character varying, 'diproses'::character varying, 'berhasil'::character varying, 'gagal'::character varying])::text[])))
);


--
-- Name: TABLE refund; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.refund IS 'Pengajuan dan proses pengembalian dana dengan potongan admin & aturan Maker-Checker';


--
-- Name: refund_id_refund_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.refund ALTER COLUMN id_refund ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.refund_id_refund_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: riwayat_status_transaksi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.riwayat_status_transaksi (
    id_riwayat bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    status_sebelumnya character varying(25),
    status_sesudahnya character varying(25) NOT NULL,
    jadwal_lama character varying(100),
    jadwal_baru character varying(100),
    id_pelaku bigint,
    alasan character varying(255),
    waktu_kejadian timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE riwayat_status_transaksi; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.riwayat_status_transaksi IS 'Log perubahan status transaksi termasuk riwayat reschedule jadwal';


--
-- Name: riwayat_status_transaksi_id_riwayat_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.riwayat_status_transaksi ALTER COLUMN id_riwayat ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.riwayat_status_transaksi_id_riwayat_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ruangan (
    id_ruangan bigint NOT NULL,
    nama_ruangan character varying(150) NOT NULL,
    slug character varying(170) NOT NULL,
    deskripsi text,
    jenis_ruangan character varying(20) NOT NULL,
    kapasitas integer NOT NULL,
    foto_ruangan character varying(255),
    status_persetujuan character varying(20) DEFAULT 'disetujui'::character varying NOT NULL,
    alasan_penolakan character varying(255),
    id_pengaju bigint,
    status_aktif boolean DEFAULT true NOT NULL,
    versi integer DEFAULT 1 NOT NULL,
    dihapus_pada timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    harga_ruangan bigint DEFAULT 0 NOT NULL,
    CONSTRAINT chk_ruangan_aktif_disetujui CHECK (((NOT status_aktif) OR ((status_persetujuan)::text = 'disetujui'::text))),
    CONSTRAINT chk_ruangan_harga CHECK ((harga_ruangan >= 0)),
    CONSTRAINT chk_ruangan_jenis CHECK (((jenis_ruangan)::text = ANY ((ARRAY['private'::character varying, 'shared'::character varying])::text[]))),
    CONSTRAINT chk_ruangan_kapasitas CHECK ((kapasitas > 0)),
    CONSTRAINT chk_ruangan_persetujuan CHECK (((status_persetujuan)::text = ANY ((ARRAY['menunggu'::character varying, 'disetujui'::character varying, 'ditolak'::character varying])::text[])))
);


--
-- Name: TABLE ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.ruangan IS 'Master ruangan coworking (private/shared) beserta status persetujuan Owner';


--
-- Name: ruangan_fasilitas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ruangan_fasilitas (
    id_ruangan_fasilitas bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    id_fasilitas bigint NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL
);


--
-- Name: TABLE ruangan_fasilitas; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.ruangan_fasilitas IS 'Relasi banyak-ke-banyak antara ruangan dan fasilitas';


--
-- Name: ruangan_fasilitas_id_ruangan_fasilitas_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.ruangan_fasilitas ALTER COLUMN id_ruangan_fasilitas ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.ruangan_fasilitas_id_ruangan_fasilitas_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: ruangan_id_ruangan_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.ruangan ALTER COLUMN id_ruangan ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.ruangan_id_ruangan_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: tahan_poin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tahan_poin (
    id_tahan_poin bigint NOT NULL,
    id_poin bigint NOT NULL,
    id_transaksi bigint NOT NULL,
    jumlah_poin integer NOT NULL,
    status_tahan character varying(20) DEFAULT 'ditahan'::character varying NOT NULL,
    waktu_kedaluwarsa timestamp with time zone NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_tahan_poin_jumlah CHECK ((jumlah_poin > 0)),
    CONSTRAINT chk_tahan_poin_status CHECK (((status_tahan)::text = ANY ((ARRAY['ditahan'::character varying, 'terpakai'::character varying, 'dilepas'::character varying])::text[])))
);


--
-- Name: TABLE tahan_poin; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.tahan_poin IS 'Penguncian sementara poin selama status transaksi menunggu_pembayaran (hold 15 menit)';


--
-- Name: tahan_poin_id_tahan_poin_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.tahan_poin ALTER COLUMN id_tahan_poin ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.tahan_poin_id_tahan_poin_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: tarif_ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tarif_ruangan (
    id_tarif bigint NOT NULL,
    id_ruangan bigint NOT NULL,
    nama_paket character varying(20) DEFAULT 'per_jam'::character varying NOT NULL,
    harga_tarif bigint NOT NULL,
    durasi_minimal integer DEFAULT 60 NOT NULL,
    durasi_maksimal integer DEFAULT 480 NOT NULL,
    berlaku_mulai timestamp with time zone DEFAULT now() NOT NULL,
    berlaku_sampai timestamp with time zone,
    versi integer DEFAULT 1 NOT NULL,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_tarif_harga CHECK (((harga_tarif >= 0) AND (durasi_minimal > 0) AND (durasi_maksimal >= durasi_minimal))),
    CONSTRAINT chk_tarif_paket CHECK (((nama_paket)::text = ANY ((ARRAY['per_jam'::character varying, 'sesi_4_jam'::character varying, 'seharian_8_jam'::character varying])::text[])))
);


--
-- Name: TABLE tarif_ruangan; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.tarif_ruangan IS 'Tarif bertingkat ruangan (per jam, sesi 4 jam, seharian 8 jam) berversi';


--
-- Name: tarif_ruangan_id_tarif_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.tarif_ruangan ALTER COLUMN id_tarif ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.tarif_ruangan_id_tarif_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: transaksi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transaksi (
    id_transaksi bigint NOT NULL,
    kode_transaksi character varying(30) NOT NULL,
    nomor_invoice character varying(30),
    id_pelanggan bigint NOT NULL,
    id_kasir_pencatat bigint,
    id_ruangan bigint NOT NULL,
    id_aturan_poin bigint,
    sumber_transaksi character varying(15) DEFAULT 'online'::character varying NOT NULL,
    nama_tamu character varying(150),
    no_hp_tamu character varying(30),
    email_tamu character varying(255),
    waktu_mulai timestamp with time zone NOT NULL,
    waktu_selesai timestamp with time zone NOT NULL,
    jumlah_orang integer DEFAULT 1 NOT NULL,
    subtotal_ruangan bigint DEFAULT 0 NOT NULL,
    subtotal_menu bigint DEFAULT 0 NOT NULL,
    poin_digunakan integer DEFAULT 0 NOT NULL,
    nilai_diskon_poin bigint DEFAULT 0 NOT NULL,
    pajak bigint DEFAULT 0 NOT NULL,
    poin_didapatkan integer DEFAULT 0 NOT NULL,
    total_bayar bigint NOT NULL,
    snapshot_harga jsonb NOT NULL,
    status_transaksi character varying(25) DEFAULT 'menunggu_pembayaran'::character varying NOT NULL,
    batas_waktu_bayar timestamp with time zone,
    jumlah_reschedule integer DEFAULT 0 NOT NULL,
    waktu_setuju_snk timestamp with time zone,
    tanggal_dibuat timestamp with time zone DEFAULT now() NOT NULL,
    tanggal_diubah timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT chk_transaksi_interval CHECK ((waktu_selesai > waktu_mulai)),
    CONSTRAINT chk_transaksi_jumlah CHECK ((jumlah_orang > 0)),
    CONSTRAINT chk_transaksi_nominal CHECK (((subtotal_ruangan >= 0) AND (subtotal_menu >= 0) AND (poin_digunakan >= 0) AND (nilai_diskon_poin >= 0) AND (pajak >= 0) AND (poin_didapatkan >= 0) AND (total_bayar >= 0) AND ((jumlah_reschedule >= 0) AND (jumlah_reschedule <= 2)))),
    CONSTRAINT chk_transaksi_status CHECK (((status_transaksi)::text = ANY ((ARRAY['menunggu_pembayaran'::character varying, 'terkonfirmasi'::character varying, 'checkin'::character varying, 'selesai'::character varying, 'dibatalkan'::character varying, 'kedaluwarsa'::character varying, 'no_show'::character varying])::text[]))),
    CONSTRAINT chk_transaksi_sumber CHECK (((sumber_transaksi)::text = ANY ((ARRAY['online'::character varying, 'walkin'::character varying])::text[])))
);


--
-- Name: TABLE transaksi; Type: COMMENT; Schema: public; Owner: -
--

COMMENT ON TABLE public.transaksi IS 'Header transaksi pemesanan ruangan & F&B (online maupun walk-in kasir)';


--
-- Name: transaksi_id_transaksi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.transaksi ALTER COLUMN id_transaksi ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.transaksi_id_transaksi_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Data for Name: aturan_poin; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.aturan_poin OVERRIDING SYSTEM VALUE VALUES (1, 1, 10000, 1, 100, 10, 30, true, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');


--
-- Data for Name: check_in_out; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: detail_paket_menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.detail_paket_menu OVERRIDING SYSTEM VALUE VALUES (5, 3, 17, 1, '2026-12-07 16:25:51+07');
INSERT INTO public.detail_paket_menu OVERRIDING SYSTEM VALUE VALUES (6, 3, 12, 1, '2026-12-07 16:25:51+07');
INSERT INTO public.detail_paket_menu OVERRIDING SYSTEM VALUE VALUES (7, 4, 14, 1, '2026-12-07 16:25:51+07');
INSERT INTO public.detail_paket_menu OVERRIDING SYSTEM VALUE VALUES (8, 4, 11, 1, '2026-12-07 16:25:51+07');


--
-- Data for Name: detail_transaksi_kursi; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: detail_transaksi_menu; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: faq; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.faq OVERRIDING SYSTEM VALUE VALUES (1, 'Bagaimana cara memesan ruang coworking di Pangrango Space?', 'Daftar atau masuk ke akun Anda, pilih ruang Private atau Shared, tentukan tanggal serta jam kunjungan (1–8 jam), pilih kursi (untuk Shared), lalu selesaikan pembayaran secara aman melalui Midtrans.', 1, true, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.faq OVERRIDING SYSTEM VALUE VALUES (2, 'Berapa lama batas waktu pembayaran setelah checkout?', 'Kursi dan jadwal yang Anda pilih akan ditahan otomatis selama 15 menit. Jika pembayaran belum diselesaikan melewati batas waktu tersebut, slot akan dilepas kembali secara otomatis.', 2, true, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.faq OVERRIDING SYSTEM VALUE VALUES (3, 'Apakah saya bisa menjadwal ulang (reschedule) pemesanan?', 'Ya, pemesanan berstatus terkonfirmasi dapat dijadwal ulang maksimal 2 kali selambat-lambatnya H-1 (24 jam sebelum waktu mulai) untuk ruangan dan durasi yang sama.', 3, true, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.faq OVERRIDING SYSTEM VALUE VALUES (4, 'Bagaimana kebijakan pembatalan dan refund?', 'Pengajuan refund mandiri tersedia bagi transaksi terkonfirmasi yang belum pernah di-reschedule, maksimal H-1 (24 jam sebelum mulai), dengan potongan biaya administrasi 10% (0% bila dibatalkan oleh pihak kafe).', 4, true, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.faq OVERRIDING SYSTEM VALUE VALUES (5, 'Bagaimana cara mendapatkan dan menukarkan poin loyalitas?', 'Setiap transaksi online yang selesai akan menghasilkan 1 poin per Rp10.000 nilai bayar bersih. Poin bernilai Rp100 per poin, dapat ditukar mulai 10 poin hingga potongan maksimal 30% subtotal.', 5, true, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');


--
-- Data for Name: fasilitas; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (9, 'Wifi berkecepatan tinggi', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (10, 'Stop kontak tiap meja', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (11, 'Sofa dan tempat duduk yang nyaman', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (12, 'Meja & kursi kerja ergonomis', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (13, 'Lampu meja pribadi', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (14, 'Layar Display / Smart TV & HDMI', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (15, 'Ruang tertutup & kedap suara', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (16, 'Whiteboard & spidol', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (17, 'Air conditioning', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.fasilitas OVERRIDING SYSTEM VALUE VALUES (18, 'Akses menu cafe & gratis air mineral', '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');


--
-- Data for Name: jam_operasional_ruangan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (29, 5, 0, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (30, 5, 1, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (31, 5, 2, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (32, 5, 3, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (33, 5, 4, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (34, 5, 5, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (35, 5, 6, '08:00:00', '22:00:00', true, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (36, 6, 0, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (37, 6, 1, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (38, 6, 2, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (39, 6, 3, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (40, 6, 4, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (41, 6, 5, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (42, 6, 6, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (43, 7, 0, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (44, 7, 1, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (45, 7, 2, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (46, 7, 3, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (47, 7, 4, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (48, 7, 5, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.jam_operasional_ruangan OVERRIDING SYSTEM VALUE VALUES (49, 7, 6, '08:00:00', '22:00:00', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: kategori_menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (1, 'Coffee', 'coffee', 1, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (2, 'Non-Coffee', 'non-coffee', 2, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (3, 'Pastry', 'pastry', 3, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (4, 'Main', 'main', 4, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (5, 'Snack', 'snack', 5, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.kategori_menu OVERRIDING SYSTEM VALUE VALUES (6, 'Paket', 'paket', 6, true, NULL, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');


--
-- Data for Name: kode_otp; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.kode_otp OVERRIDING SYSTEM VALUE VALUES (4, 8, 'reset_password', '$2y$12$z89opsM.xp6e6m2Iz.GdTuiiUqxp1PyF/ktRH3ixbQpCOXxFnPYP2', 0, 5, '2026-12-07 16:22:16+07', '2026-12-07 16:13:32+07', '2026-12-07 16:12:16+07');
INSERT INTO public.kode_otp OVERRIDING SYSTEM VALUE VALUES (1, 8, 'reset_password', '$2y$12$Ts4WXt30zZCyzH/eQ56FZupReo/bMIWm0utT4VuZG27IEjDCt8/6G', 5, 5, '2026-12-07 16:13:31+07', NULL, '2026-12-07 16:02:09+07');
INSERT INTO public.kode_otp OVERRIDING SYSTEM VALUE VALUES (2, 8, 'reset_password', '$2y$12$C46N/xhSUcM33jWpshkhwOK3K9P8gjhi1T0.lq5ZUBKnSM7ZFbT8m', 5, 5, '2026-12-07 16:13:31+07', NULL, '2026-12-07 16:03:50+07');
INSERT INTO public.kode_otp OVERRIDING SYSTEM VALUE VALUES (3, 8, 'reset_password', '$2y$12$qlFcB8RYDabe6l.AuNJeIOx9uRmM7M5pf8EmI7dRopytHMr1lR4o6', 5, 5, '2026-12-07 16:13:31+07', NULL, '2026-12-07 16:09:57+07');


--
-- Data for Name: kursi_ruangan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (33, 6, 'A1', 'MEJA ZONA A', 'Meja kerja A — Kursi A1', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (34, 6, 'A2', 'MEJA ZONA A', 'Meja kerja A — Kursi A2', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (35, 6, 'A3', 'MEJA ZONA A', 'Meja kerja A — Kursi A3', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (36, 6, 'A4', 'MEJA ZONA A', 'Meja kerja A — Kursi A4', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (37, 6, 'B1', 'MEJA ZONA B', 'Meja kerja B — Kursi B1', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (38, 6, 'B2', 'MEJA ZONA B', 'Meja kerja B — Kursi B2', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (39, 6, 'B3', 'MEJA ZONA B', 'Meja kerja B — Kursi B3', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (40, 6, 'B4', 'MEJA ZONA B', 'Meja kerja B — Kursi B4', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (41, 6, 'C1', 'MEJA ZONA C', 'Meja kerja C — Kursi C1', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (42, 6, 'C2', 'MEJA ZONA C', 'Meja kerja C — Kursi C2', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (43, 6, 'C3', 'MEJA ZONA C', 'Meja kerja C — Kursi C3', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (44, 6, 'C4', 'MEJA ZONA C', 'Meja kerja C — Kursi C4', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (45, 6, 'D1', 'MEJA ZONA D', 'Meja kerja D — Kursi D1', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (46, 6, 'D2', 'MEJA ZONA D', 'Meja kerja D — Kursi D2', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (47, 6, 'D3', 'MEJA ZONA D', 'Meja kerja D — Kursi D3', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.kursi_ruangan OVERRIDING SYSTEM VALUE VALUES (48, 6, 'D4', 'MEJA ZONA D', 'Meja kerja D — Kursi D4', true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: log_audit; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (1, 8, 'ubah_password_mandiri', 'autentikasi', 'pengguna', 8, NULL, '{"sesi_lain_dikeluarkan": true}', '127.0.0.1', '2026-12-07 16:01:29+07');
INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (2, 8, 'permintaan_otp_reset_password', 'autentikasi', 'kode_otp', 1, NULL, '{"tujuan": "reset_password"}', '127.0.0.1', '2026-12-07 16:02:09+07');
INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (3, 8, 'permintaan_otp_reset_password', 'autentikasi', 'kode_otp', 2, NULL, '{"tujuan": "reset_password"}', '127.0.0.1', '2026-12-07 16:03:50+07');
INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (4, 8, 'permintaan_otp_reset_password', 'autentikasi', 'kode_otp', 3, NULL, '{"tujuan": "reset_password"}', '127.0.0.1', '2026-12-07 16:10:01+07');
INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (5, 8, 'permintaan_otp_reset_password', 'autentikasi', 'kode_otp', 4, NULL, '{"tujuan": "reset_password"}', '127.0.0.1', '2026-12-07 16:12:22+07');
INSERT INTO public.log_audit OVERRIDING SYSTEM VALUE VALUES (6, 8, 'reset_password_otp', 'autentikasi', 'pengguna', 8, NULL, '{"id_otp": 4, "metode": "otp_gmail", "sesi_lain_dikeluarkan": true}', '127.0.0.1', '2026-12-07 16:13:32+07');


--
-- Data for Name: log_webhook_pembayaran; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (8, 1, 'Butterscotch Sea Salt Latte', 'butterscotch-sea-salt-latte', 'Espresso, Susu Creamy, Sirup Butterscotch, dan Sea Salt Foam yang gurih lembut.', 'images/latte.jpg', 35000, NULL, true, true, 'disetujui', NULL, 3, '{"badge": "Signature", "sizes": [{"label": "Reguler (250 ml)", "price": 35000}, {"label": "Large (350 ml)", "price": 41000}], "servings": [{"key": "iced", "label": "Dingin (Iced)"}, {"key": "hot", "label": "Panas (Hot)"}], "sub_category": "Signature Coffee", "flavor_profile": "Manis karamel, creamy, buttery, dengan sentuhan gurih."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (9, 1, 'Iced Pangrango Americano', 'iced-pangrango-americano', 'Double shot espresso arabika Pangrango dengan air mineral dingin yang bold & segar.', 'images/americano.jpg', 20000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Reguler (250 ml)", "price": 20000}, {"label": "Large (350 ml)", "price": 26000}], "servings": [{"key": "iced", "label": "Dingin (Iced)"}, {"key": "hot", "label": "Panas (Hot)"}], "sub_category": "Classic Espresso", "flavor_profile": "Bold, clean, sedikit floral dengan aftertaste cokelat hitam."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (10, 1, 'Hot Artisan Caffe Latte', 'hot-artisan-caffe-latte', 'Espresso single origin berpadu susu steamed halus dengan sentuhan latte art hangat.', 'images/butterscotch.jpg', 30000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Signature", "sizes": [{"label": "Reguler (250 ml)", "price": 30000}, {"label": "Large (350 ml)", "price": 36000}], "servings": [{"key": "hot", "label": "Panas (Hot)"}, {"key": "iced", "label": "Dingin (Iced)"}], "sub_category": "Signature Coffee", "flavor_profile": "Creamy susu steamed halus dengan aroma espresso seimbang."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (11, 2, 'Lychee Mint Iced Tea', 'lychee-mint-iced-tea', 'Teh seduh premium dengan buah leci utuh manis dan daun mint dingin menyegarkan.', 'images/lctea.jpg', 28000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Favorit", "sizes": [{"label": "Reguler (300 ml)", "price": 28000}, {"label": "Large (400 ml)", "price": 34000}], "servings": [{"key": "iced", "label": "Dingin (Iced)"}], "sub_category": "Artisan Tea", "flavor_profile": "Manis segar buah leci dengan aroma teh dan daun mint dingin."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (12, 2, 'Blue Citrus Sparkle', 'blue-citrus-sparkle', 'Mocktail soda biru dengan perasan jeruk nipis segar dan aroma daun mint dingin.', 'images/mocktail.jpg', 32000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Reguler (300 ml)", "price": 32000}, {"label": "Large (400 ml)", "price": 38000}], "servings": [{"key": "iced", "label": "Dingin (Iced)"}], "sub_category": "Refreshing Mocktail", "flavor_profile": "Asam manis segar jeruk nipis dengan sensasi soda berkarbonasi."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (13, 4, 'Beef Steak Spaghetti Aglio', 'beef-steak-spaghetti-aglio', 'Spaghetti tumis bawang putih dan jamur dengan irisan beef steak juicy & rosemary.', 'images/spaghetti.jpg', 60000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Chef Choice", "sizes": [{"label": "Reguler Plate", "price": 60000}, {"label": "Large Plate", "price": 75000}], "servings": [], "sub_category": "Pasta & Western", "flavor_profile": "Gurih bawang putih, smoky beef, dengan aroma rosemary."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (14, 4, 'Crispy Chicken Katsu Bowl', 'crispy-chicken-katsu-bowl', 'Ayam katsu renyah disajikan dengan nasi hangat, tumis sayuran, dan saus wijen.', 'images/katsu.jpg', 40000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Best Seller", "sizes": [{"label": "Reguler Bowl", "price": 40000}, {"label": "Double Katsu", "price": 52000}], "servings": [], "sub_category": "Rice Bowl", "flavor_profile": "Renyah daging ayam katsu dengan saus teriyaki wijen gurih manis."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (15, 3, 'Sea Salt Butter Bread', 'sea-salt-butter-bread', 'Roti panggang lembut dengan isian butter gurih meleleh dan taburan sea salt.', 'images/saltbread.jpg', 32000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Fresh Baked", "sizes": [{"label": "1 Pcs", "price": 18000}, {"label": "Box Isi 2 Pcs", "price": 32000}], "servings": [], "sub_category": "Artisan Bakery", "flavor_profile": "Lembut empuk dengan rasa butter gurih dan sentuhan sea salt."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (16, 3, 'Choco Almond Croissant', 'choco-almond-croissant', 'Croissant berlapis renyah dengan siraman dark chocolate lumer dan almond panggang.', 'images/croissant.jpg', 32000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Best Seller", "sizes": [{"label": "Single (1 Pcs)", "price": 32000}, {"label": "Duo Box (2 Pcs)", "price": 60000}], "servings": [], "sub_category": "French Pastry", "flavor_profile": "Flaky renyah berpadu manis dark chocolate dan gurih almond."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (17, 5, 'Crispy Cheese Potato Ball', 'crispy-cheese-potato-ball', 'Bola kentang goreng renyah isi keju lumer, lengkap dengan saus mayo dan sambal.', 'images/ball.jpg', 30000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Reguler (6 Pcs)", "price": 30000}, {"label": "Sharing (10 Pcs)", "price": 45000}], "servings": [], "sub_category": "Savory Bites", "flavor_profile": "Renyah di luar, lembut kentang dan keju lumer di dalam."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (18, 5, 'Cinnamon Churros', 'cinnamon-churros', 'Churros renyah bertabur gula kayu manis hangat lengkap dengan cocolan dark chocolate.', 'images/churros.jpg', 30000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": "Favorit", "sizes": [{"label": "Reguler (5 Pcs)", "price": 30000}, {"label": "Sharing (9 Pcs)", "price": 48000}], "servings": [], "sub_category": "Sweet Bites", "flavor_profile": "Renyah manis kayu manis berpadu dark chocolate pekat."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (19, 3, 'Classic Butter Croissant', 'classic-butter-croissant', 'Croissant klasik Prancis dengan aroma butter premium, renyah di luar dan lembut.', 'images/oricroissant.jpg', 26000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Single (1 Pcs)", "price": 26000}, {"label": "Duo Box (2 Pcs)", "price": 48000}], "servings": [], "sub_category": "French Pastry", "flavor_profile": "Aroma butter Prancis yang kaya dengan tekstur flaky lembut."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (20, 3, 'Strawberry Cream Shortcake', 'strawberry-cream-shortcake', 'Sponge cake lembut berlapis whipped cream ringan dengan potongan stroberi segar.', 'images/cake.jpg', 38000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "1 Slice", "price": 38000}, {"label": "2 Slices", "price": 72000}], "servings": [], "sub_category": "Artisan Cake", "flavor_profile": "Manis ringan whipped cream dengan segar asam stroberi."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (21, 3, 'Blueberry Custard Pie', 'blueberry-custard-pie', 'Tartlet renyah berisi custard vanila lembut dengan selai blueberry & beri segar.', 'images/pie.jpg', 34000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "1 Pcs", "price": 34000}, {"label": "Box Isi 2 Pcs", "price": 64000}], "servings": [], "sub_category": "Tart & Pie", "flavor_profile": "Kulit pie renyah, custard vanilla lembut, dan blueberry segar."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (22, 5, 'Vanilla Cream Choux', 'vanilla-cream-choux', 'Kue sus renyah dengan isian krim custard vanila melimpah dan taburan gula halus.', 'images/soes.jpg', 22000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Single (1 Pcs)", "price": 22000}, {"label": "Box Isi 3 Pcs", "price": 60000}], "servings": [], "sub_category": "Sweet Bites", "flavor_profile": "Kulit sus ringan dengan isian diplomat cream vanilla melimpah."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (23, 5, 'Matcha Cherry Macaroon', 'matcha-cherry-macaroon', 'Macaroon matcha renyah-lembut berpadu isian selai ceri manis dan krim vanila.', 'images/macaroon.jpg', 28000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Isi 2 Pcs", "price": 28000}, {"label": "Box Isi 4 Pcs", "price": 52000}], "servings": [], "sub_category": "Sweet Patisserie", "flavor_profile": "Matcha earthy berpadu manis-asam selai ceri dan krim susu."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (24, 5, 'Assorted Cream Mochi', 'assorted-cream-mochi', 'Mochi kenyal aneka rasa: stroberi segar, matcha creamy, kacang merah, dan susu.', 'images/moci.jpg', 28000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Isi 2 Pcs", "price": 28000}, {"label": "Assorted 4 Pcs", "price": 52000}], "servings": [], "sub_category": "Japanese Dessert", "flavor_profile": "Kenyal lembut dengan isian buah, matcha, kacang merah, dan krim."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu OVERRIDING SYSTEM VALUE VALUES (25, 5, 'Caramel Banana Roll', 'caramel-banana-roll', 'Pisang gulung karamel renyah dengan siraman saus gula aren dan kacang sangrai.', 'images/pisang.jpg', 25000, NULL, true, false, 'disetujui', NULL, 3, '{"badge": null, "sizes": [{"label": "Reguler (4 Pcs)", "price": 25000}, {"label": "Large (6 Pcs)", "price": 35000}], "servings": [], "sub_category": "Sweet Bites", "flavor_profile": "Manis karamel gula aren dengan pisang hangat dan kacang gurih."}', 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: menu_bonus_ruangan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.menu_bonus_ruangan OVERRIDING SYSTEM VALUE VALUES (3, 6, 9, 1, true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.menu_bonus_ruangan OVERRIDING SYSTEM VALUE VALUES (4, 7, 8, 4, true, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.migrations VALUES (7, '2026_12_07_000001_create_pengguna_otp_poin_tables', 1);
INSERT INTO public.migrations VALUES (8, '2026_12_07_000002_create_ruangan_dan_fasilitas_tables', 1);
INSERT INTO public.migrations VALUES (9, '2026_12_07_000003_create_menu_dan_paket_tables', 1);
INSERT INTO public.migrations VALUES (10, '2026_12_07_000004_create_transaksi_dan_kunjungan_tables', 1);
INSERT INTO public.migrations VALUES (11, '2026_12_07_000005_create_pembayaran_webhook_refund_tables', 1);
INSERT INTO public.migrations VALUES (12, '2026_12_07_000006_create_persetujuan_ledger_audit_config_tables', 1);
INSERT INTO public.migrations VALUES (13, '2026_12_08_000007_add_harga_ruangan_to_ruangan_table', 2);


--
-- Data for Name: mutasi_poin; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: paket_menu; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.paket_menu OVERRIDING SYSTEM VALUE VALUES (3, 6, 'Fresh Focus Combo', 'fresh-focus-combo', 'Roti Bakar (Club / Telur, Daging, Keju, Sayur) + Kentang Goreng & Lime Squash.', 'images/sandwich.jpg', 55000, 50000, true, true, 'disetujui', NULL, 3, 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.paket_menu OVERRIDING SYSTEM VALUE VALUES (4, 6, 'Lunch Break Fuel', 'lunch-break-fuel', 'Nasi Goreng Spesial (Ayam Panggang, Telur, Sayuran Segar) + Iced Lemon Tea / Es Teh.', 'images/nasgor.jpg', 60000, 55000, true, true, 'disetujui', NULL, 3, 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pengaturan_sistem; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (1, 'durasi_hold_menit', '{"nilai": 15}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (2, 'batas_reschedule_jam', '{"nilai": 24}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (3, 'batas_refund_jam', '{"nilai": 24}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (4, 'maks_reschedule', '{"nilai": 2}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (5, 'maks_hari_booking_kedepan', '{"nilai": 30}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (6, 'persen_potongan_refund', '{"nilai": 10}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (7, 'persen_pajak', '{"nilai": 0}', 1, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (8, 'grace_no_show_menit', '{"nilai": 30}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (9, 'auto_checkout_menit', '{"nilai": 30}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (10, 'nama_kafe', '{"nilai": "Pangrango Space — Coffee & Work"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (11, 'alamat_kafe', '{"nilai": "Jl. Pangrango No. 18, Bogor Tengah, Kota Bogor, Jawa Barat 16128"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (12, 'telepon_kafe', '{"nilai": "+62 812-1000-2026"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (14, 'konten_tentang', '{"ringkasan": "Pangrango Space memadukan ruang kerja ergonomis, internet berkecepatan tinggi, dan coffee bar artisan dalam satu atap.", "jam_operasional": "Setiap Hari, 08:00 – 22:00 WIB"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (15, 'link_maps', '{"url": "https://maps.google.com/?q=Pangrango+Space+Bogor"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (17, 'meta_seo_default', '{"title": "Pangrango Space — Cafe & Coworking Space Bogor", "description": "Pesan ruang meeting private, shared desk coworking, dan menu kopi spesialti secara online di Pangrango Space Bogor."}', 1, '2026-12-07 15:43:12+07', '2026-12-07 15:43:12+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (13, 'konten_hero', '{"judul": "Where Good Ideas Find Their Place", "subjudul": "Coworking space tenang dengan racikan kopi spesialti di jantung Kota Bogor."}', 1, '2026-12-07 15:43:12+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengaturan_sistem OVERRIDING SYSTEM VALUE VALUES (16, 'sosial_media', '{"whatsapp": "https://wa.me/6281210002026", "instagram": "https://instagram.com/pangrangospace"}', 1, '2026-12-07 15:43:12+07', '2026-12-07 16:25:50+07');


--
-- Data for Name: pengecualian_jadwal_ruangan; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pengecualian_pembayaran; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pengguna; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (8, 'Rafid Muzakki Putra Andryan', 'muzakkirafid18@gmail.com', '085122978237', '$2y$12$4KMQij67Y1Ny0kH7q.unTeUbMAxS6xL3xjqmTA/NlU5k.3PS.7DiC', 'pelanggan', true, 'disetujui', NULL, NULL, NULL, 'FklN9Fbt2BUdqt0KRmjFUAwJD1D3c5yZT6uU3tEdg1jYtqWbtg5MNmTifVrn', '2026-12-07 15:59:12+07', '2026-12-07 16:13:32+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (1, 'Hendra Kusuma', 'owner@pangrangoweb.id', '081210000001', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'owner', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (2, 'Aldi Pratama', 'superadmin@pangrangoweb.id', '081210000002', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'superadmin', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (3, 'Bagas Wijaya', 'admin@pangrangoweb.id', '081210000003', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'admin', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (4, 'Rina Oktavia', 'finance@pangrangoweb.id', '081210000004', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'finance', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (5, 'Barista Nadia', 'kasir@pangrangoweb.id', '081210000005', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'kasir', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (6, 'Dina Aulia', 'pelanggan@pangrangoweb.id', '081210000006', '$2y$12$unLWWMCArfNQH2QjgfyAXOYO98N9KTAB/KrovpRkeTYN.tBQSlfiq', 'pelanggan', true, 'disetujui', NULL, NULL, '2026-12-07 16:25:50+07', NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');
INSERT INTO public.pengguna OVERRIDING SYSTEM VALUE VALUES (7, 'Walk-in Guest', 'walkin@pangrangoweb.local', NULL, '$2y$12$REBQ0tUgA0RfPWRzFz.Lb.w50fkLKkooLZc.Hi5pwLinmQsTlFPHu', 'pelanggan', false, 'disetujui', NULL, NULL, NULL, NULL, '2026-12-07 15:43:11+07', '2026-12-07 16:25:50+07');


--
-- Data for Name: permintaan_persetujuan; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: poin; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.poin OVERRIDING SYSTEM VALUE VALUES (1, 6, 320, 0, '2026-12-07 15:43:11+07', '2026-12-07 15:43:11+07');
INSERT INTO public.poin OVERRIDING SYSTEM VALUE VALUES (2, 8, 0, 0, '2026-12-07 15:59:12+07', '2026-12-07 15:59:12+07');


--
-- Data for Name: refund; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: riwayat_status_transaksi; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ruangan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.ruangan OVERRIDING SYSTEM VALUE VALUES (5, 'Chill Corner', 'chill-corner', 'Area duduk santai (sofa atau bean bag) untuk kerja ringan, membaca, atau mengobrol santai sambil ngopi.', 'private', 4, 'images/chill.jpg', 'disetujui', NULL, 3, true, 1, NULL, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07', 40000);
INSERT INTO public.ruangan OVERRIDING SYSTEM VALUE VALUES (6, 'Shared Spot', 'shared-spot', 'Meja individu di ruang terbuka (hot desking) untuk pengunjung yang bekerja sendiri dengan sistem sewa per kursi.', 'shared', 16, 'images/share.jpg', 'disetujui', NULL, 3, true, 1, NULL, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07', 50000);
INSERT INTO public.ruangan OVERRIDING SYSTEM VALUE VALUES (7, 'Private Space', 'private-space', 'Ruangan tertutup dan kedap suara untuk rapat tim, kelas kecil, atau acara privat tanpa terganggu suasana kafe.', 'private', 10, 'images/private.jpg', 'disetujui', NULL, 3, true, 1, NULL, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07', 200000);


--
-- Data for Name: ruangan_fasilitas; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (23, 5, 9, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (24, 5, 10, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (25, 5, 11, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (26, 5, 14, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (27, 5, 17, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (28, 5, 18, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (29, 6, 9, '2026-12-07 16:25:50+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (30, 6, 10, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (31, 6, 12, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (32, 6, 13, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (33, 6, 17, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (34, 6, 18, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (35, 7, 9, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (36, 7, 15, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (37, 7, 14, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (38, 7, 16, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (39, 7, 17, '2026-12-07 16:25:51+07');
INSERT INTO public.ruangan_fasilitas OVERRIDING SYSTEM VALUE VALUES (40, 7, 18, '2026-12-07 16:25:51+07');


--
-- Data for Name: tahan_poin; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: tarif_ruangan; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (13, 5, 'per_jam', 40000, 60, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (14, 5, 'sesi_4_jam', 144000, 240, 240, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (15, 5, 'seharian_8_jam', 256000, 480, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:50+07', '2026-12-07 16:25:50+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (16, 6, 'per_jam', 50000, 60, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (17, 6, 'sesi_4_jam', 180000, 240, 240, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (18, 6, 'seharian_8_jam', 320000, 480, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (19, 7, 'per_jam', 200000, 60, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (20, 7, 'sesi_4_jam', 720000, 240, 240, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');
INSERT INTO public.tarif_ruangan OVERRIDING SYSTEM VALUE VALUES (21, 7, 'seharian_8_jam', 1280000, 480, 480, '2026-12-07 00:00:00+07', NULL, 1, '2026-12-07 16:25:51+07', '2026-12-07 16:25:51+07');


--
-- Data for Name: transaksi; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Name: aturan_poin_id_aturan_poin_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.aturan_poin_id_aturan_poin_seq', 1, true);


--
-- Name: check_in_out_id_checkin_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.check_in_out_id_checkin_seq', 1, false);


--
-- Name: detail_paket_menu_id_detail_paket_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.detail_paket_menu_id_detail_paket_seq', 8, true);


--
-- Name: detail_transaksi_kursi_id_detail_kursi_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.detail_transaksi_kursi_id_detail_kursi_seq', 1, false);


--
-- Name: detail_transaksi_menu_id_detail_menu_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.detail_transaksi_menu_id_detail_menu_seq', 1, false);


--
-- Name: faq_id_faq_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.faq_id_faq_seq', 5, true);


--
-- Name: fasilitas_id_fasilitas_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.fasilitas_id_fasilitas_seq', 18, true);


--
-- Name: jam_operasional_ruangan_id_jam_operasional_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.jam_operasional_ruangan_id_jam_operasional_seq', 49, true);


--
-- Name: kategori_menu_id_kategori_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.kategori_menu_id_kategori_seq', 6, true);


--
-- Name: kode_otp_id_otp_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.kode_otp_id_otp_seq', 4, true);


--
-- Name: kursi_ruangan_id_kursi_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.kursi_ruangan_id_kursi_seq', 48, true);


--
-- Name: log_audit_id_log_audit_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.log_audit_id_log_audit_seq', 6, true);


--
-- Name: log_webhook_pembayaran_id_webhook_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.log_webhook_pembayaran_id_webhook_seq', 1, false);


--
-- Name: menu_bonus_ruangan_id_bonus_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_bonus_ruangan_id_bonus_seq', 4, true);


--
-- Name: menu_id_menu_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.menu_id_menu_seq', 25, true);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 13, true);


--
-- Name: mutasi_poin_id_mutasi_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.mutasi_poin_id_mutasi_seq', 1, false);


--
-- Name: paket_menu_id_paket_menu_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.paket_menu_id_paket_menu_seq', 4, true);


--
-- Name: pembayaran_id_pembayaran_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pembayaran_id_pembayaran_seq', 1, false);


--
-- Name: pengaturan_sistem_id_pengaturan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pengaturan_sistem_id_pengaturan_seq', 17, true);


--
-- Name: pengecualian_jadwal_ruangan_id_pengecualian_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pengecualian_jadwal_ruangan_id_pengecualian_seq', 1, false);


--
-- Name: pengecualian_pembayaran_id_pengecualian_bayar_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pengecualian_pembayaran_id_pengecualian_bayar_seq', 1, false);


--
-- Name: pengguna_id_pengguna_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pengguna_id_pengguna_seq', 8, true);


--
-- Name: permintaan_persetujuan_id_persetujuan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.permintaan_persetujuan_id_persetujuan_seq', 1, false);


--
-- Name: poin_id_poin_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.poin_id_poin_seq', 2, true);


--
-- Name: refund_id_refund_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.refund_id_refund_seq', 1, false);


--
-- Name: riwayat_status_transaksi_id_riwayat_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.riwayat_status_transaksi_id_riwayat_seq', 1, false);


--
-- Name: ruangan_fasilitas_id_ruangan_fasilitas_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ruangan_fasilitas_id_ruangan_fasilitas_seq', 40, true);


--
-- Name: ruangan_id_ruangan_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ruangan_id_ruangan_seq', 7, true);


--
-- Name: tahan_poin_id_tahan_poin_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tahan_poin_id_tahan_poin_seq', 1, false);


--
-- Name: tarif_ruangan_id_tarif_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tarif_ruangan_id_tarif_seq', 21, true);


--
-- Name: transaksi_id_transaksi_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transaksi_id_transaksi_seq', 1, false);


--
-- Name: aturan_poin aturan_poin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.aturan_poin
    ADD CONSTRAINT aturan_poin_pkey PRIMARY KEY (id_aturan_poin);


--
-- Name: aturan_poin aturan_poin_versi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.aturan_poin
    ADD CONSTRAINT aturan_poin_versi_key UNIQUE (versi);


--
-- Name: check_in_out check_in_out_id_transaksi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.check_in_out
    ADD CONSTRAINT check_in_out_id_transaksi_key UNIQUE (id_transaksi);


--
-- Name: check_in_out check_in_out_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.check_in_out
    ADD CONSTRAINT check_in_out_pkey PRIMARY KEY (id_checkin);


--
-- Name: detail_paket_menu detail_paket_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_paket_menu
    ADD CONSTRAINT detail_paket_menu_pkey PRIMARY KEY (id_detail_paket);


--
-- Name: detail_transaksi_kursi detail_transaksi_kursi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_kursi
    ADD CONSTRAINT detail_transaksi_kursi_pkey PRIMARY KEY (id_detail_kursi);


--
-- Name: detail_transaksi_menu detail_transaksi_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_menu
    ADD CONSTRAINT detail_transaksi_menu_pkey PRIMARY KEY (id_detail_menu);


--
-- Name: faq faq_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.faq
    ADD CONSTRAINT faq_pkey PRIMARY KEY (id_faq);


--
-- Name: fasilitas fasilitas_nama_fasilitas_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fasilitas
    ADD CONSTRAINT fasilitas_nama_fasilitas_key UNIQUE (nama_fasilitas);


--
-- Name: fasilitas fasilitas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fasilitas
    ADD CONSTRAINT fasilitas_pkey PRIMARY KEY (id_fasilitas);


--
-- Name: jam_operasional_ruangan jam_operasional_ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jam_operasional_ruangan
    ADD CONSTRAINT jam_operasional_ruangan_pkey PRIMARY KEY (id_jam_operasional);


--
-- Name: kategori_menu kategori_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kategori_menu
    ADD CONSTRAINT kategori_menu_pkey PRIMARY KEY (id_kategori);


--
-- Name: kategori_menu kategori_menu_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kategori_menu
    ADD CONSTRAINT kategori_menu_slug_key UNIQUE (slug);


--
-- Name: kode_otp kode_otp_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kode_otp
    ADD CONSTRAINT kode_otp_pkey PRIMARY KEY (id_otp);


--
-- Name: kursi_ruangan kursi_ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kursi_ruangan
    ADD CONSTRAINT kursi_ruangan_pkey PRIMARY KEY (id_kursi);


--
-- Name: log_audit log_audit_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.log_audit
    ADD CONSTRAINT log_audit_pkey PRIMARY KEY (id_log_audit);


--
-- Name: log_webhook_pembayaran log_webhook_pembayaran_kunci_kejadian_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.log_webhook_pembayaran
    ADD CONSTRAINT log_webhook_pembayaran_kunci_kejadian_key UNIQUE (kunci_kejadian);


--
-- Name: log_webhook_pembayaran log_webhook_pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.log_webhook_pembayaran
    ADD CONSTRAINT log_webhook_pembayaran_pkey PRIMARY KEY (id_webhook);


--
-- Name: menu_bonus_ruangan menu_bonus_ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_bonus_ruangan
    ADD CONSTRAINT menu_bonus_ruangan_pkey PRIMARY KEY (id_bonus);


--
-- Name: menu menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_pkey PRIMARY KEY (id_menu);


--
-- Name: menu menu_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_slug_key UNIQUE (slug);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: mutasi_poin mutasi_poin_kunci_kejadian_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mutasi_poin
    ADD CONSTRAINT mutasi_poin_kunci_kejadian_key UNIQUE (kunci_kejadian);


--
-- Name: mutasi_poin mutasi_poin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mutasi_poin
    ADD CONSTRAINT mutasi_poin_pkey PRIMARY KEY (id_mutasi);


--
-- Name: paket_menu paket_menu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_menu
    ADD CONSTRAINT paket_menu_pkey PRIMARY KEY (id_paket_menu);


--
-- Name: paket_menu paket_menu_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_menu
    ADD CONSTRAINT paket_menu_slug_key UNIQUE (slug);


--
-- Name: pembayaran pembayaran_kode_order_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_kode_order_key UNIQUE (kode_order);


--
-- Name: pembayaran pembayaran_kunci_idempoten_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_kunci_idempoten_key UNIQUE (kunci_idempoten);


--
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (id_pembayaran);


--
-- Name: pembayaran pembayaran_referensi_penyedia_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_referensi_penyedia_key UNIQUE (referensi_penyedia);


--
-- Name: pengaturan_sistem pengaturan_sistem_kunci_pengaturan_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengaturan_sistem
    ADD CONSTRAINT pengaturan_sistem_kunci_pengaturan_key UNIQUE (kunci_pengaturan);


--
-- Name: pengaturan_sistem pengaturan_sistem_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengaturan_sistem
    ADD CONSTRAINT pengaturan_sistem_pkey PRIMARY KEY (id_pengaturan);


--
-- Name: pengecualian_jadwal_ruangan pengecualian_jadwal_ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_jadwal_ruangan
    ADD CONSTRAINT pengecualian_jadwal_ruangan_pkey PRIMARY KEY (id_pengecualian);


--
-- Name: pengecualian_pembayaran pengecualian_pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_pembayaran
    ADD CONSTRAINT pengecualian_pembayaran_pkey PRIMARY KEY (id_pengecualian_bayar);


--
-- Name: pengguna pengguna_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_email_key UNIQUE (email);


--
-- Name: pengguna pengguna_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_pkey PRIMARY KEY (id_pengguna);


--
-- Name: permintaan_persetujuan permintaan_persetujuan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permintaan_persetujuan
    ADD CONSTRAINT permintaan_persetujuan_pkey PRIMARY KEY (id_persetujuan);


--
-- Name: poin poin_id_pengguna_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.poin
    ADD CONSTRAINT poin_id_pengguna_key UNIQUE (id_pengguna);


--
-- Name: poin poin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.poin
    ADD CONSTRAINT poin_pkey PRIMARY KEY (id_poin);


--
-- Name: refund refund_kode_refund_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_kode_refund_key UNIQUE (kode_refund);


--
-- Name: refund refund_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_pkey PRIMARY KEY (id_refund);


--
-- Name: riwayat_status_transaksi riwayat_status_transaksi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status_transaksi
    ADD CONSTRAINT riwayat_status_transaksi_pkey PRIMARY KEY (id_riwayat);


--
-- Name: ruangan_fasilitas ruangan_fasilitas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan_fasilitas
    ADD CONSTRAINT ruangan_fasilitas_pkey PRIMARY KEY (id_ruangan_fasilitas);


--
-- Name: ruangan ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan
    ADD CONSTRAINT ruangan_pkey PRIMARY KEY (id_ruangan);


--
-- Name: ruangan ruangan_slug_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan
    ADD CONSTRAINT ruangan_slug_key UNIQUE (slug);


--
-- Name: tahan_poin tahan_poin_id_transaksi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tahan_poin
    ADD CONSTRAINT tahan_poin_id_transaksi_key UNIQUE (id_transaksi);


--
-- Name: tahan_poin tahan_poin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tahan_poin
    ADD CONSTRAINT tahan_poin_pkey PRIMARY KEY (id_tahan_poin);


--
-- Name: tarif_ruangan tarif_ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tarif_ruangan
    ADD CONSTRAINT tarif_ruangan_pkey PRIMARY KEY (id_tarif);


--
-- Name: transaksi transaksi_kode_transaksi_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_kode_transaksi_key UNIQUE (kode_transaksi);


--
-- Name: transaksi transaksi_nomor_invoice_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_nomor_invoice_key UNIQUE (nomor_invoice);


--
-- Name: transaksi transaksi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_pkey PRIMARY KEY (id_transaksi);


--
-- Name: detail_paket_menu uq_detail_paket_menu; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_paket_menu
    ADD CONSTRAINT uq_detail_paket_menu UNIQUE (id_paket_menu, id_menu);


--
-- Name: detail_transaksi_kursi uq_detail_transaksi_kursi; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_kursi
    ADD CONSTRAINT uq_detail_transaksi_kursi UNIQUE (id_transaksi, id_kursi);


--
-- Name: jam_operasional_ruangan uq_jam_operasional_hari; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jam_operasional_ruangan
    ADD CONSTRAINT uq_jam_operasional_hari UNIQUE (id_ruangan, hari_dalam_minggu);


--
-- Name: kursi_ruangan uq_kursi_ruangan_id; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kursi_ruangan
    ADD CONSTRAINT uq_kursi_ruangan_id UNIQUE (id_ruangan, id_kursi);


--
-- Name: kursi_ruangan uq_kursi_ruangan_kode; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kursi_ruangan
    ADD CONSTRAINT uq_kursi_ruangan_kode UNIQUE (id_ruangan, kode_kursi);


--
-- Name: menu_bonus_ruangan uq_menu_bonus_ruangan; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_bonus_ruangan
    ADD CONSTRAINT uq_menu_bonus_ruangan UNIQUE (id_ruangan, id_menu);


--
-- Name: ruangan_fasilitas uq_ruangan_fasilitas; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan_fasilitas
    ADD CONSTRAINT uq_ruangan_fasilitas UNIQUE (id_ruangan, id_fasilitas);


--
-- Name: transaksi uq_transaksi_ruangan; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT uq_transaksi_ruangan UNIQUE (id_transaksi, id_ruangan);


--
-- Name: idx_detail_kursi_id_kursi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_detail_kursi_id_kursi ON public.detail_transaksi_kursi USING btree (id_kursi);


--
-- Name: idx_detail_kursi_ruangan_kursi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_detail_kursi_ruangan_kursi ON public.detail_transaksi_kursi USING btree (id_ruangan, id_kursi);


--
-- Name: idx_detail_menu_transaksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_detail_menu_transaksi ON public.detail_transaksi_menu USING btree (id_transaksi);


--
-- Name: idx_kode_otp_pengguna_tujuan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kode_otp_pengguna_tujuan ON public.kode_otp USING btree (id_pengguna, tujuan, waktu_kedaluwarsa);


--
-- Name: idx_log_audit_modul_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_log_audit_modul_waktu ON public.log_audit USING btree (modul, waktu_kejadian);


--
-- Name: idx_menu_kategori_tersedia; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_menu_kategori_tersedia ON public.menu USING btree (id_kategori, status_tersedia, status_persetujuan);


--
-- Name: idx_mutasi_poin_transaksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_mutasi_poin_transaksi ON public.mutasi_poin USING btree (id_transaksi);


--
-- Name: idx_mutasi_poin_waktu; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_mutasi_poin_waktu ON public.mutasi_poin USING btree (id_poin, waktu_kejadian);


--
-- Name: idx_paket_menu_kategori_tersedia; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_paket_menu_kategori_tersedia ON public.paket_menu USING btree (id_kategori, status_tersedia, status_persetujuan);


--
-- Name: idx_pembayaran_pencatat; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pembayaran_pencatat ON public.pembayaran USING btree (id_pencatat, waktu_bayar);


--
-- Name: idx_pembayaran_transaksi_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pembayaran_transaksi_status ON public.pembayaran USING btree (id_transaksi, status_pembayaran);


--
-- Name: idx_pengecualian_bayar_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pengecualian_bayar_status ON public.pengecualian_pembayaran USING btree (status_penanganan, tanggal_dibuat);


--
-- Name: idx_pengecualian_jadwal; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pengecualian_jadwal ON public.pengecualian_jadwal_ruangan USING btree (id_ruangan, waktu_mulai, waktu_selesai);


--
-- Name: idx_pengguna_peran_aktif; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pengguna_peran_aktif ON public.pengguna USING btree (peran, status_aktif);


--
-- Name: idx_persetujuan_status_aksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_persetujuan_status_aksi ON public.permintaan_persetujuan USING btree (status_persetujuan, jenis_aksi);


--
-- Name: idx_refund_pembayaran_status; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_refund_pembayaran_status ON public.refund USING btree (id_pembayaran, status_refund);


--
-- Name: idx_refund_transaksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_refund_transaksi ON public.refund USING btree (id_transaksi);


--
-- Name: idx_riwayat_status_transaksi; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_riwayat_status_transaksi ON public.riwayat_status_transaksi USING btree (id_transaksi, waktu_kejadian);


--
-- Name: idx_ruangan_jenis_aktif; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_ruangan_jenis_aktif ON public.ruangan USING btree (jenis_ruangan, status_aktif, status_persetujuan);


--
-- Name: idx_tarif_ruangan_berlaku; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_tarif_ruangan_berlaku ON public.tarif_ruangan USING btree (id_ruangan, berlaku_mulai, berlaku_sampai);


--
-- Name: idx_transaksi_hold; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_transaksi_hold ON public.transaksi USING btree (status_transaksi, batas_waktu_bayar);


--
-- Name: idx_transaksi_ketersediaan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_transaksi_ketersediaan ON public.transaksi USING btree (id_ruangan, status_transaksi, waktu_mulai, waktu_selesai);


--
-- Name: idx_transaksi_pelanggan; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_transaksi_pelanggan ON public.transaksi USING btree (id_pelanggan, tanggal_dibuat);


--
-- Name: uq_aturan_poin_satu_aktif; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX uq_aturan_poin_satu_aktif ON public.aturan_poin USING btree (status_aktif) WHERE (status_aktif = true);


--
-- Name: uq_tarif_ruangan_aktif; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX uq_tarif_ruangan_aktif ON public.tarif_ruangan USING btree (id_ruangan, nama_paket) WHERE (berlaku_sampai IS NULL);


--
-- Name: check_in_out check_in_out_id_kasir_check_in_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.check_in_out
    ADD CONSTRAINT check_in_out_id_kasir_check_in_fkey FOREIGN KEY (id_kasir_check_in) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: check_in_out check_in_out_id_kasir_check_out_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.check_in_out
    ADD CONSTRAINT check_in_out_id_kasir_check_out_fkey FOREIGN KEY (id_kasir_check_out) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: check_in_out check_in_out_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.check_in_out
    ADD CONSTRAINT check_in_out_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: detail_paket_menu detail_paket_menu_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_paket_menu
    ADD CONSTRAINT detail_paket_menu_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE RESTRICT;


--
-- Name: detail_paket_menu detail_paket_menu_id_paket_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_paket_menu
    ADD CONSTRAINT detail_paket_menu_id_paket_menu_fkey FOREIGN KEY (id_paket_menu) REFERENCES public.paket_menu(id_paket_menu) ON DELETE CASCADE;


--
-- Name: detail_transaksi_menu detail_transaksi_menu_id_bonus_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_menu
    ADD CONSTRAINT detail_transaksi_menu_id_bonus_fkey FOREIGN KEY (id_bonus) REFERENCES public.menu_bonus_ruangan(id_bonus) ON DELETE RESTRICT;


--
-- Name: detail_transaksi_menu detail_transaksi_menu_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_menu
    ADD CONSTRAINT detail_transaksi_menu_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE RESTRICT;


--
-- Name: detail_transaksi_menu detail_transaksi_menu_id_paket_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_menu
    ADD CONSTRAINT detail_transaksi_menu_id_paket_menu_fkey FOREIGN KEY (id_paket_menu) REFERENCES public.paket_menu(id_paket_menu) ON DELETE RESTRICT;


--
-- Name: detail_transaksi_menu detail_transaksi_menu_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_menu
    ADD CONSTRAINT detail_transaksi_menu_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: detail_transaksi_kursi fk_detail_kursi_ruangan_kursi; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_kursi
    ADD CONSTRAINT fk_detail_kursi_ruangan_kursi FOREIGN KEY (id_ruangan, id_kursi) REFERENCES public.kursi_ruangan(id_ruangan, id_kursi) ON DELETE RESTRICT;


--
-- Name: detail_transaksi_kursi fk_detail_kursi_transaksi_ruangan; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.detail_transaksi_kursi
    ADD CONSTRAINT fk_detail_kursi_transaksi_ruangan FOREIGN KEY (id_transaksi, id_ruangan) REFERENCES public.transaksi(id_transaksi, id_ruangan) ON DELETE RESTRICT;


--
-- Name: jam_operasional_ruangan jam_operasional_ruangan_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jam_operasional_ruangan
    ADD CONSTRAINT jam_operasional_ruangan_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: kode_otp kode_otp_id_pengguna_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kode_otp
    ADD CONSTRAINT kode_otp_id_pengguna_fkey FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE CASCADE;


--
-- Name: kursi_ruangan kursi_ruangan_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kursi_ruangan
    ADD CONSTRAINT kursi_ruangan_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: log_audit log_audit_id_pelaku_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.log_audit
    ADD CONSTRAINT log_audit_id_pelaku_fkey FOREIGN KEY (id_pelaku) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: log_webhook_pembayaran log_webhook_pembayaran_id_pembayaran_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.log_webhook_pembayaran
    ADD CONSTRAINT log_webhook_pembayaran_id_pembayaran_fkey FOREIGN KEY (id_pembayaran) REFERENCES public.pembayaran(id_pembayaran) ON DELETE SET NULL;


--
-- Name: menu_bonus_ruangan menu_bonus_ruangan_id_menu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_bonus_ruangan
    ADD CONSTRAINT menu_bonus_ruangan_id_menu_fkey FOREIGN KEY (id_menu) REFERENCES public.menu(id_menu) ON DELETE RESTRICT;


--
-- Name: menu_bonus_ruangan menu_bonus_ruangan_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu_bonus_ruangan
    ADD CONSTRAINT menu_bonus_ruangan_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: menu menu_id_kategori_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_id_kategori_fkey FOREIGN KEY (id_kategori) REFERENCES public.kategori_menu(id_kategori) ON DELETE RESTRICT;


--
-- Name: menu menu_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.menu
    ADD CONSTRAINT menu_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: mutasi_poin mutasi_poin_id_pelaku_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mutasi_poin
    ADD CONSTRAINT mutasi_poin_id_pelaku_fkey FOREIGN KEY (id_pelaku) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: mutasi_poin mutasi_poin_id_poin_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mutasi_poin
    ADD CONSTRAINT mutasi_poin_id_poin_fkey FOREIGN KEY (id_poin) REFERENCES public.poin(id_poin) ON DELETE RESTRICT;


--
-- Name: mutasi_poin mutasi_poin_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mutasi_poin
    ADD CONSTRAINT mutasi_poin_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: paket_menu paket_menu_id_kategori_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_menu
    ADD CONSTRAINT paket_menu_id_kategori_fkey FOREIGN KEY (id_kategori) REFERENCES public.kategori_menu(id_kategori) ON DELETE RESTRICT;


--
-- Name: paket_menu paket_menu_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.paket_menu
    ADD CONSTRAINT paket_menu_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: pembayaran pembayaran_id_pencatat_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_id_pencatat_fkey FOREIGN KEY (id_pencatat) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: pembayaran pembayaran_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: pengecualian_jadwal_ruangan pengecualian_jadwal_ruangan_id_pembuat_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_jadwal_ruangan
    ADD CONSTRAINT pengecualian_jadwal_ruangan_id_pembuat_fkey FOREIGN KEY (id_pembuat) REFERENCES public.pengguna(id_pengguna) ON DELETE SET NULL;


--
-- Name: pengecualian_jadwal_ruangan pengecualian_jadwal_ruangan_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_jadwal_ruangan
    ADD CONSTRAINT pengecualian_jadwal_ruangan_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: pengecualian_pembayaran pengecualian_pembayaran_id_pembayaran_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_pembayaran
    ADD CONSTRAINT pengecualian_pembayaran_id_pembayaran_fkey FOREIGN KEY (id_pembayaran) REFERENCES public.pembayaran(id_pembayaran) ON DELETE RESTRICT;


--
-- Name: pengecualian_pembayaran pengecualian_pembayaran_id_penanggung_jawab_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_pembayaran
    ADD CONSTRAINT pengecualian_pembayaran_id_penanggung_jawab_fkey FOREIGN KEY (id_penanggung_jawab) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: pengecualian_pembayaran pengecualian_pembayaran_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengecualian_pembayaran
    ADD CONSTRAINT pengecualian_pembayaran_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: pengguna pengguna_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengguna
    ADD CONSTRAINT pengguna_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: permintaan_persetujuan permintaan_persetujuan_id_pemeriksa_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permintaan_persetujuan
    ADD CONSTRAINT permintaan_persetujuan_id_pemeriksa_fkey FOREIGN KEY (id_pemeriksa) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: permintaan_persetujuan permintaan_persetujuan_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permintaan_persetujuan
    ADD CONSTRAINT permintaan_persetujuan_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: poin poin_id_pengguna_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.poin
    ADD CONSTRAINT poin_id_pengguna_fkey FOREIGN KEY (id_pengguna) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: refund refund_id_pembayaran_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_id_pembayaran_fkey FOREIGN KEY (id_pembayaran) REFERENCES public.pembayaran(id_pembayaran) ON DELETE RESTRICT;


--
-- Name: refund refund_id_pemeriksa_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_id_pemeriksa_fkey FOREIGN KEY (id_pemeriksa) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: refund refund_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: refund refund_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.refund
    ADD CONSTRAINT refund_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: riwayat_status_transaksi riwayat_status_transaksi_id_pelaku_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status_transaksi
    ADD CONSTRAINT riwayat_status_transaksi_id_pelaku_fkey FOREIGN KEY (id_pelaku) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: riwayat_status_transaksi riwayat_status_transaksi_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.riwayat_status_transaksi
    ADD CONSTRAINT riwayat_status_transaksi_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: ruangan_fasilitas ruangan_fasilitas_id_fasilitas_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan_fasilitas
    ADD CONSTRAINT ruangan_fasilitas_id_fasilitas_fkey FOREIGN KEY (id_fasilitas) REFERENCES public.fasilitas(id_fasilitas) ON DELETE RESTRICT;


--
-- Name: ruangan_fasilitas ruangan_fasilitas_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan_fasilitas
    ADD CONSTRAINT ruangan_fasilitas_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: ruangan ruangan_id_pengaju_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan
    ADD CONSTRAINT ruangan_id_pengaju_fkey FOREIGN KEY (id_pengaju) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: tahan_poin tahan_poin_id_poin_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tahan_poin
    ADD CONSTRAINT tahan_poin_id_poin_fkey FOREIGN KEY (id_poin) REFERENCES public.poin(id_poin) ON DELETE RESTRICT;


--
-- Name: tahan_poin tahan_poin_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tahan_poin
    ADD CONSTRAINT tahan_poin_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE RESTRICT;


--
-- Name: tarif_ruangan tarif_ruangan_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tarif_ruangan
    ADD CONSTRAINT tarif_ruangan_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE CASCADE;


--
-- Name: transaksi transaksi_id_aturan_poin_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_aturan_poin_fkey FOREIGN KEY (id_aturan_poin) REFERENCES public.aturan_poin(id_aturan_poin) ON DELETE RESTRICT;


--
-- Name: transaksi transaksi_id_kasir_pencatat_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_kasir_pencatat_fkey FOREIGN KEY (id_kasir_pencatat) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: transaksi transaksi_id_pelanggan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_pelanggan_fkey FOREIGN KEY (id_pelanggan) REFERENCES public.pengguna(id_pengguna) ON DELETE RESTRICT;


--
-- Name: transaksi transaksi_id_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_ruangan_fkey FOREIGN KEY (id_ruangan) REFERENCES public.ruangan(id_ruangan) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict ovJxM4ffoZbmvuaaRsHDjCuPddvN1aKd4HpYBitkNaJpf6XNW1vdtUUtabbKQoR

