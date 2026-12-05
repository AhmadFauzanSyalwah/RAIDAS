--
-- PostgreSQL database dump
--

\restrict R8ObP06A3r6t2AUDsAIGvoWkyHcQ5NcGaUgUCbfvgcm7ofeVO8ktVenKS0ZfSRn

-- Dumped from database version 19.0
-- Dumped by pg_dump version 19.0

-- Started on 2026-12-05 22:11:07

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
-- TOC entry 245 (class 1259 OID 16944)
-- Name: camera_images; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.camera_images (
    id bigint NOT NULL,
    filename character varying(255) NOT NULL,
    image_path text NOT NULL,
    captured_at timestamp with time zone NOT NULL,
    file_size bigint,
    content_type character varying(50) DEFAULT 'image/jpeg'::character varying,
    source character varying(20) DEFAULT 'automatic'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT check_camera_source CHECK (((source)::text = ANY ((ARRAY['automatic'::character varying, 'manual'::character varying])::text[])))
);


ALTER TABLE public.camera_images OWNER TO postgres;

--
-- TOC entry 244 (class 1259 OID 16943)
-- Name: camera_images_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.camera_images_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.camera_images_id_seq OWNER TO postgres;

--
-- TOC entry 5190 (class 0 OID 0)
-- Dependencies: 244
-- Name: camera_images_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.camera_images_id_seq OWNED BY public.camera_images.id;


--
-- TOC entry 233 (class 1259 OID 16811)
-- Name: data_sensor; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.data_sensor (
    id_data integer NOT NULL,
    ketinggian_air double precision,
    tingkat_kekeruhan double precision,
    pencahayaan double precision,
    id_pemantauan integer,
    jarak_sensor_cm double precision,
    nilai_adc_kekeruhan integer,
    tegangan_adc_kekeruhan double precision,
    tegangan_sensor_kekeruhan double precision,
    status_air character varying(50),
    status_sensor_ketinggian_air character varying(50),
    status_sensor_kekeruhan character varying(50),
    status_cahaya character varying(50),
    status_lampu character varying(50),
    data_firebase jsonb
);


ALTER TABLE public.data_sensor OWNER TO postgres;

--
-- TOC entry 234 (class 1259 OID 16817)
-- Name: data_sensor_id_data_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.data_sensor_id_data_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.data_sensor_id_data_seq OWNER TO postgres;

--
-- TOC entry 5191 (class 0 OID 0)
-- Dependencies: 234
-- Name: data_sensor_id_data_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.data_sensor_id_data_seq OWNED BY public.data_sensor.id_data;


--
-- TOC entry 235 (class 1259 OID 16819)
-- Name: gambar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.gambar (
    id_gambar integer NOT NULL,
    waktu_pengambilan timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    path_gambar text NOT NULL,
    sumber_pengambilan character varying(100),
    id_pemantauan integer
);


ALTER TABLE public.gambar OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 16827)
-- Name: gambar_id_gambar_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.gambar_id_gambar_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.gambar_id_gambar_seq OWNER TO postgres;

--
-- TOC entry 5192 (class 0 OID 0)
-- Dependencies: 236
-- Name: gambar_id_gambar_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.gambar_id_gambar_seq OWNED BY public.gambar.id_gambar;


--
-- TOC entry 243 (class 1259 OID 16924)
-- Name: hasil_prediksi_cnn; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.hasil_prediksi_cnn (
    id_prediksi bigint NOT NULL,
    device_id character varying(100) NOT NULL,
    kelas character varying(50) NOT NULL,
    prob_berisiko double precision NOT NULL,
    confidence double precision NOT NULL,
    threshold double precision DEFAULT 0.5 NOT NULL,
    nama_model character varying(255) NOT NULL,
    nama_file character varying(255),
    path_gambar text,
    waktu_prediksi timestamp without time zone NOT NULL,
    created_at timestamp without time zone DEFAULT now() NOT NULL
);


ALTER TABLE public.hasil_prediksi_cnn OWNER TO postgres;

--
-- TOC entry 242 (class 1259 OID 16923)
-- Name: hasil_prediksi_cnn_id_prediksi_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.hasil_prediksi_cnn_id_prediksi_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.hasil_prediksi_cnn_id_prediksi_seq OWNER TO postgres;

--
-- TOC entry 5193 (class 0 OID 0)
-- Dependencies: 242
-- Name: hasil_prediksi_cnn_id_prediksi_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.hasil_prediksi_cnn_id_prediksi_seq OWNED BY public.hasil_prediksi_cnn.id_prediksi;


--
-- TOC entry 225 (class 1259 OID 16778)
-- Name: operator; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.operator (
    id_operator integer NOT NULL,
    nama_operator character varying(150) NOT NULL,
    username character varying(50) NOT NULL,
    password character varying(255) NOT NULL
);


ALTER TABLE public.operator OWNER TO postgres;

--
-- TOC entry 226 (class 1259 OID 16785)
-- Name: operator_id_operator_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.operator_id_operator_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.operator_id_operator_seq OWNER TO postgres;

--
-- TOC entry 5194 (class 0 OID 0)
-- Dependencies: 226
-- Name: operator_id_operator_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.operator_id_operator_seq OWNED BY public.operator.id_operator;


--
-- TOC entry 231 (class 1259 OID 16803)
-- Name: pemantauan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pemantauan (
    id_pemantauan integer NOT NULL,
    waktu_pemantauan timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    jenis_pemantauan character varying(50),
    id_perangkat integer,
    id_permintaan integer,
    waktu_diterima timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.pemantauan OWNER TO postgres;

--
-- TOC entry 232 (class 1259 OID 16809)
-- Name: pemantauan_id_pemantauan_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pemantauan_id_pemantauan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pemantauan_id_pemantauan_seq OWNER TO postgres;

--
-- TOC entry 5195 (class 0 OID 0)
-- Dependencies: 232
-- Name: pemantauan_id_pemantauan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pemantauan_id_pemantauan_seq OWNED BY public.pemantauan.id_pemantauan;


--
-- TOC entry 237 (class 1259 OID 16829)
-- Name: penumpukan_sampah; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.penumpukan_sampah (
    id_penumpukan integer NOT NULL,
    jumlah_objek integer,
    tingkat_penumpukan character varying(50),
    hasil_deteksi text,
    confidence double precision,
    id_gambar integer,
    prob_berisiko double precision,
    nama_model character varying(100)
);


ALTER TABLE public.penumpukan_sampah OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 16835)
-- Name: penumpukan_sampah_id_penumpukan_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.penumpukan_sampah_id_penumpukan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.penumpukan_sampah_id_penumpukan_seq OWNER TO postgres;

--
-- TOC entry 5196 (class 0 OID 0)
-- Dependencies: 238
-- Name: penumpukan_sampah_id_penumpukan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.penumpukan_sampah_id_penumpukan_seq OWNED BY public.penumpukan_sampah.id_penumpukan;


--
-- TOC entry 227 (class 1259 OID 16787)
-- Name: perangkat_iot; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.perangkat_iot (
    id_perangkat integer NOT NULL,
    nama_perangkat character varying(100) NOT NULL,
    jenis_perangkat character varying(50),
    lokasi text,
    status_perangkat character varying(50)
);


ALTER TABLE public.perangkat_iot OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 16794)
-- Name: perangkat_iot_id_perangkat_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.perangkat_iot_id_perangkat_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.perangkat_iot_id_perangkat_seq OWNER TO postgres;

--
-- TOC entry 5197 (class 0 OID 0)
-- Dependencies: 228
-- Name: perangkat_iot_id_perangkat_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.perangkat_iot_id_perangkat_seq OWNED BY public.perangkat_iot.id_perangkat;


--
-- TOC entry 229 (class 1259 OID 16796)
-- Name: permintaan_gambar; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.permintaan_gambar (
    id_permintaan integer NOT NULL,
    waktu_permintaan timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    status_permintaan character varying(50),
    id_operator integer,
    id_perangkat integer
);


ALTER TABLE public.permintaan_gambar OWNER TO postgres;

--
-- TOC entry 230 (class 1259 OID 16801)
-- Name: permintaan_gambar_id_permintaan_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.permintaan_gambar_id_permintaan_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.permintaan_gambar_id_permintaan_seq OWNER TO postgres;

--
-- TOC entry 5198 (class 0 OID 0)
-- Dependencies: 230
-- Name: permintaan_gambar_id_permintaan_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.permintaan_gambar_id_permintaan_seq OWNED BY public.permintaan_gambar.id_permintaan;


--
-- TOC entry 241 (class 1259 OID 16911)
-- Name: sessions; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


ALTER TABLE public.sessions OWNER TO postgres;

--
-- TOC entry 239 (class 1259 OID 16837)
-- Name: status_kondisi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.status_kondisi (
    id_status integer NOT NULL,
    waktu_status timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    status_kondisi character varying(50),
    keterangan text,
    id_pemantauan integer,
    id_penumpukan integer
);


ALTER TABLE public.status_kondisi OWNER TO postgres;

--
-- TOC entry 240 (class 1259 OID 16844)
-- Name: status_kondisi_id_status_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.status_kondisi_id_status_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.status_kondisi_id_status_seq OWNER TO postgres;

--
-- TOC entry 5199 (class 0 OID 0)
-- Dependencies: 240
-- Name: status_kondisi_id_status_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.status_kondisi_id_status_seq OWNED BY public.status_kondisi.id_status;


--
-- TOC entry 4966 (class 2604 OID 16947)
-- Name: camera_images id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.camera_images ALTER COLUMN id SET DEFAULT nextval('public.camera_images_id_seq'::regclass);


--
-- TOC entry 4957 (class 2604 OID 16818)
-- Name: data_sensor id_data; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.data_sensor ALTER COLUMN id_data SET DEFAULT nextval('public.data_sensor_id_data_seq'::regclass);


--
-- TOC entry 4958 (class 2604 OID 16828)
-- Name: gambar id_gambar; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gambar ALTER COLUMN id_gambar SET DEFAULT nextval('public.gambar_id_gambar_seq'::regclass);


--
-- TOC entry 4963 (class 2604 OID 16927)
-- Name: hasil_prediksi_cnn id_prediksi; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.hasil_prediksi_cnn ALTER COLUMN id_prediksi SET DEFAULT nextval('public.hasil_prediksi_cnn_id_prediksi_seq'::regclass);


--
-- TOC entry 4950 (class 2604 OID 16786)
-- Name: operator id_operator; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.operator ALTER COLUMN id_operator SET DEFAULT nextval('public.operator_id_operator_seq'::regclass);


--
-- TOC entry 4954 (class 2604 OID 16810)
-- Name: pemantauan id_pemantauan; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemantauan ALTER COLUMN id_pemantauan SET DEFAULT nextval('public.pemantauan_id_pemantauan_seq'::regclass);


--
-- TOC entry 4960 (class 2604 OID 16836)
-- Name: penumpukan_sampah id_penumpukan; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penumpukan_sampah ALTER COLUMN id_penumpukan SET DEFAULT nextval('public.penumpukan_sampah_id_penumpukan_seq'::regclass);


--
-- TOC entry 4951 (class 2604 OID 16795)
-- Name: perangkat_iot id_perangkat; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.perangkat_iot ALTER COLUMN id_perangkat SET DEFAULT nextval('public.perangkat_iot_id_perangkat_seq'::regclass);


--
-- TOC entry 4952 (class 2604 OID 16802)
-- Name: permintaan_gambar id_permintaan; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.permintaan_gambar ALTER COLUMN id_permintaan SET DEFAULT nextval('public.permintaan_gambar_id_permintaan_seq'::regclass);


--
-- TOC entry 4961 (class 2604 OID 16845)
-- Name: status_kondisi id_status; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_kondisi ALTER COLUMN id_status SET DEFAULT nextval('public.status_kondisi_id_status_seq'::regclass);


--
-- TOC entry 5184 (class 0 OID 16944)
-- Dependencies: 245
-- Data for Name: camera_images; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.camera_images (id, filename, image_path, captured_at, file_size, content_type, source, created_at) FROM stdin;
\.


--
-- TOC entry 5172 (class 0 OID 16811)
-- Dependencies: 233
-- Data for Name: data_sensor; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.data_sensor (id_data, ketinggian_air, tingkat_kekeruhan, pencahayaan, id_pemantauan, jarak_sensor_cm, nilai_adc_kekeruhan, tegangan_adc_kekeruhan, tegangan_sensor_kekeruhan, status_air, status_sensor_ketinggian_air, status_sensor_kekeruhan, status_cahaya, status_lampu, data_firebase) FROM stdin;
1	\N	\N	10.83333	1	\N	4095	3.3	4.95	TIDAK_VALID	TIDAK_VALID	NORMAL	GELAP	MENYALA	{"pencahayaan": {"status_lampu": "MENYALA", "status_cahaya": "GELAP", "intensitas_cahaya": 10.83333}, "kekeruhan_air": {"nilai_adc": 4095, "tegangan_adc": 3.3, "status_sensor": "NORMAL", "tegangan_sensor": 4.95}, "ketinggian_air": {"status_air": "TIDAK_VALID", "status_sensor": "TIDAK_VALID"}}
2	\N	\N	8.33333	5	26.8912	1464	1.223	\N	BAHAYA	DI LUAR AREA PEMANTAUAN	NORMAL	GELAP	MATI	{"led": "ON", "kontrol": {"led": "ON"}, "pencahayaan": {"status_lampu": "MATI", "status_cahaya": "GELAP", "intensitas_cahaya": 8.33333}, "kekeruhan_air": {"nilai_adc": 1464, "tegangan_adc": 1.223, "status_sensor": "NORMAL", "status_kekeruhan": "BELUM_DIKALIBRASI"}, "ketinggian_air": {"persentase": 82.772, "status_air": "BAHAYA", "status_sensor": "DI LUAR AREA PEMANTAUAN", "tinggi_air_cm": 33.1088, "jarak_sensor_cm": 26.8912}, "status_koneksi": "ESP32 terhubung"}
\.


--
-- TOC entry 5174 (class 0 OID 16819)
-- Dependencies: 235
-- Data for Name: gambar; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.gambar (id_gambar, waktu_pengambilan, path_gambar, sumber_pengambilan, id_pemantauan) FROM stdin;
1	2026-11-28 21:56:26	uploads/20261128_215626_38bbc704-7dd6-4bfc-853f-5b49ef0646e9_1698980985.jpeg	esp32-01	2
2	2026-11-28 22:08:08	uploads/20261128_220808_Screenshot 2026-11-14 122045.jpeg	esp32-01	3
3	2026-11-29 13:14:04	uploads/20261129_131404_Screenshot 2026-11-28 220524.png	esp32-01	4
\.


--
-- TOC entry 5182 (class 0 OID 16924)
-- Dependencies: 243
-- Data for Name: hasil_prediksi_cnn; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.hasil_prediksi_cnn (id_prediksi, device_id, kelas, prob_berisiko, confidence, threshold, nama_model, nama_file, path_gambar, waktu_prediksi, created_at) FROM stdin;
1	esp32-01	berisiko	0.9953	0.9953	0.5	mobilenetv2_aman_berisiko	20261129_132724_Screenshot 2026-11-28 220719.png	uploads/20261129_132724_Screenshot 2026-11-28 220719.png	2026-11-29 13:27:24	2026-11-29 13:27:24.950568
2	esp32-01	berisiko	0.8998	0.8998	0.5	mobilenetv2_aman_berisiko	20261129_151406_Screenshot_2026-11-28_220524.png	uploads/20261129_151406_Screenshot_2026-11-28_220524.png	2026-11-29 15:14:06	2026-11-29 15:14:07.05561
3	esp32-01	aman	0.1617	0.8383	0.5	mobilenetv2_aman_berisiko	20261129_151736_38bbc704-7dd6-4bfc-853f-5b49ef0646e9_1698980985.jpeg	uploads/20261129_151736_38bbc704-7dd6-4bfc-853f-5b49ef0646e9_1698980985.jpeg	2026-11-29 15:17:36	2026-11-29 15:17:36.886129
4	esp32-01	aman	0.0561	0.9439	0.5	mobilenetv2_aman_berisiko	20261129_153150_17.jpeg	uploads/20261129_153150_17.jpeg	2026-11-29 15:31:50	2026-11-29 15:31:50.619053
5	esp32-01	aman	0.1988	0.8012	0.5	mobilenetv2_aman_berisiko	20261129_180258_20261128231954.jpg	uploads/20261129_180258_20261128231954.jpg	2026-11-29 18:02:58	2026-11-29 18:02:58.873239
6	esp32-01	aman	0.0179	0.9821	0.5	mobilenetv2_aman_berisiko	20261129_180632_raidas_20261129_180626_347690.jpg	uploads/20261129_180632_raidas_20261129_180626_347690.jpg	2026-11-29 18:06:32	2026-11-29 18:06:32.909344
7	esp32-01	aman	0.0372	0.9628	0.5	mobilenetv2_aman_berisiko	20261129_181429_raidas_20261129_181423_052712.jpg	uploads/20261129_181429_raidas_20261129_181423_052712.jpg	2026-11-29 18:14:29	2026-11-29 18:14:29.616194
8	esp32-01	aman	0.0208	0.9792	0.5	mobilenetv2_aman_berisiko	20261129_181530_raidas_20261129_181524_205537.jpg	uploads/20261129_181530_raidas_20261129_181524_205537.jpg	2026-11-29 18:15:30	2026-11-29 18:15:30.933655
9	esp32-01	aman	0.478	0.522	0.5	mobilenetv2_aman_berisiko	20261129_181603_raidas_20261129_181557_292334.jpg	uploads/20261129_181603_raidas_20261129_181557_292334.jpg	2026-11-29 18:16:03	2026-11-29 18:16:03.863297
10	esp32-01	aman	0.4285	0.5715	0.5	mobilenetv2_aman_berisiko	20261129_181654_raidas_20261129_181647_782959.jpg	uploads/20261129_181654_raidas_20261129_181647_782959.jpg	2026-11-29 18:16:54	2026-11-29 18:16:54.210764
11	esp32-01	aman	0.0076	0.9924	0.5	mobilenetv2_aman_berisiko	20261129_181719_raidas_20261129_181713_524542.jpg	uploads/20261129_181719_raidas_20261129_181713_524542.jpg	2026-11-29 18:17:19	2026-11-29 18:17:19.916696
12	esp32-01	berisiko	0.5871	0.5871	0.5	mobilenetv2_aman_berisiko	20261129_181818_raidas_20261129_181811_523070.jpg	uploads/20261129_181818_raidas_20261129_181811_523070.jpg	2026-11-29 18:18:18	2026-11-29 18:18:18.400142
13	esp32-01	berisiko	0.6846	0.6846	0.5	mobilenetv2_aman_berisiko	20261129_181844_raidas_20261129_181838_125950.jpg	uploads/20261129_181844_raidas_20261129_181838_125950.jpg	2026-11-29 18:18:44	2026-11-29 18:18:44.474364
14	esp32-01	aman	0.0561	0.9439	0.5	mobilenetv2_aman_berisiko	20261129_190347_17.jpeg	uploads/20261129_190347_17.jpeg	2026-11-29 19:03:47	2026-11-29 19:03:47.966084
15	esp32-01	aman	0.0029	0.9971	0.5	mobilenetv2_aman_berisiko	20261129_191502_Screenshot_2026-11-14_122045.jpeg	uploads/20261129_191502_Screenshot_2026-11-14_122045.jpeg	2026-11-29 19:15:02	2026-11-29 19:15:02.231606
16	esp32-01	aman	0.0476	0.9524	0.5	mobilenetv2_aman_berisiko	20261129_192905_raidas_20261129_192859_225430.jpg	uploads/20261129_192905_raidas_20261129_192859_225430.jpg	2026-11-29 19:29:05	2026-11-29 19:29:05.642646
17	esp32-01	aman	0.1987	0.8013	0.5	mobilenetv2_aman_berisiko	20261129_202905_raidas_20261129_202858_807082.jpg	uploads/20261129_202905_raidas_20261129_202858_807082.jpg	2026-11-29 20:29:05	2026-11-29 20:29:05.406535
18	esp32-01	aman	0.0043	0.9957	0.5	mobilenetv2_aman_berisiko	20261129_203142_raidas_20261129_203136_546180.jpg	uploads/20261129_203142_raidas_20261129_203136_546180.jpg	2026-11-29 20:31:42	2026-11-29 20:31:42.189172
19	esp32-01	aman	0.1722	0.8278	0.5	mobilenetv2_aman_berisiko	20261129_203203_raidas_20261129_203158_463706.jpg	uploads/20261129_203203_raidas_20261129_203158_463706.jpg	2026-11-29 20:32:03	2026-11-29 20:32:03.823188
20	esp32-01	aman	0.2344	0.7656	0.5	mobilenetv2_aman_berisiko	20261129_203223_raidas_20261129_203218_094855.jpg	uploads/20261129_203223_raidas_20261129_203218_094855.jpg	2026-11-29 20:32:23	2026-11-29 20:32:23.344275
21	esp32-01	aman	0.0576	0.9424	0.5	mobilenetv2_aman_berisiko	20261129_203233_raidas_20261129_203227_785009.jpg	uploads/20261129_203233_raidas_20261129_203227_785009.jpg	2026-11-29 20:32:33	2026-11-29 20:32:33.32713
22	esp32-01	aman	0.1552	0.8448	0.5	mobilenetv2_aman_berisiko	20261129_203254_raidas_20261129_203249_700149.jpg	uploads/20261129_203254_raidas_20261129_203249_700149.jpg	2026-11-29 20:32:54	2026-11-29 20:32:55.038809
23	esp32-01	berisiko	0.5547	0.5547	0.5	mobilenetv2_aman_berisiko	20261129_203310_raidas_20261129_203305_246594.jpg	uploads/20261129_203310_raidas_20261129_203305_246594.jpg	2026-11-29 20:33:10	2026-11-29 20:33:10.656698
24	esp32-01	aman	0.4029	0.5971	0.5	mobilenetv2_aman_berisiko	20261129_203323_raidas_20261129_203318_697583.jpg	uploads/20261129_203323_raidas_20261129_203318_697583.jpg	2026-11-29 20:33:23	2026-11-29 20:33:23.952136
25	esp32-01	aman	0.0431	0.9569	0.5	mobilenetv2_aman_berisiko	20261129_203333_raidas_20261129_203327_877271.jpg	uploads/20261129_203333_raidas_20261129_203327_877271.jpg	2026-11-29 20:33:33	2026-11-29 20:33:33.257377
26	esp32-01	aman	0.1743	0.8257	0.5	mobilenetv2_aman_berisiko	20261129_203413_raidas_20261129_203408_072205.jpg	uploads/20261129_203413_raidas_20261129_203408_072205.jpg	2026-11-29 20:34:13	2026-11-29 20:34:13.521321
27	esp32-01	aman	0.1258	0.8742	0.5	mobilenetv2_aman_berisiko	20261129_203458_raidas_20261129_203453_641932.jpg	uploads/20261129_203458_raidas_20261129_203453_641932.jpg	2026-11-29 20:34:58	2026-11-29 20:34:58.98165
28	esp32-01	aman	0.0239	0.9761	0.5	mobilenetv2_aman_berisiko	20261129_203635_raidas_20261129_203630_221082.jpg	uploads/20261129_203635_raidas_20261129_203630_221082.jpg	2026-11-29 20:36:35	2026-11-29 20:36:35.559198
29	esp32-01	aman	0.0646	0.9354	0.5	mobilenetv2_aman_berisiko	20261129_203841_raidas_20261129_203835_803922.jpg	uploads/20261129_203841_raidas_20261129_203835_803922.jpg	2026-11-29 20:38:41	2026-11-29 20:38:41.261654
30	esp32-01	aman	0.2039	0.7961	0.5	mobilenetv2_aman_berisiko	20261129_203916_raidas_20261129_203910_600388.jpg	uploads/20261129_203916_raidas_20261129_203910_600388.jpg	2026-11-29 20:39:16	2026-11-29 20:39:16.234744
31	esp32-01	berisiko	0.7417	0.7417	0.5	mobilenetv2_aman_berisiko	20261129_203951_dwadadaw.jpeg	uploads/20261129_203951_dwadadaw.jpeg	2026-11-29 20:39:51	2026-11-29 20:39:51.633332
32	esp32-01	berisiko	0.766	0.766	0.5	mobilenetv2_aman_berisiko	20261129_204356_raidas_20261129_204351_333301.jpg	uploads/20261129_204356_raidas_20261129_204351_333301.jpg	2026-11-29 20:43:56	2026-11-29 20:43:56.922511
33	esp32-01	berisiko	0.5993	0.5993	0.5	mobilenetv2_aman_berisiko	20261129_204435_raidas_20261129_204430_604020.jpg	uploads/20261129_204435_raidas_20261129_204430_604020.jpg	2026-11-29 20:44:35	2026-11-29 20:44:35.997677
34	esp32-01	berisiko	0.5543	0.5543	0.5	mobilenetv2_aman_berisiko	20261129_204500_raidas_20261129_204455_241233.jpg	uploads/20261129_204500_raidas_20261129_204455_241233.jpg	2026-11-29 20:45:00	2026-11-29 20:45:00.659987
35	esp32-01	aman	0.4423	0.5577	0.5	mobilenetv2_aman_berisiko	20261129_204528_raidas_20261129_204522_884859.jpg	uploads/20261129_204528_raidas_20261129_204522_884859.jpg	2026-11-29 20:45:28	2026-11-29 20:45:28.222445
36	esp32-01	berisiko	0.5212	0.5212	0.5	mobilenetv2_aman_berisiko	20261129_204546_raidas_20261129_204541_561379.jpg	uploads/20261129_204546_raidas_20261129_204541_561379.jpg	2026-11-29 20:45:46	2026-11-29 20:45:46.88887
37	esp32-01	aman	0.0857	0.9143	0.5	mobilenetv2_aman_berisiko	20261129_204625_raidas_20261129_204620_076902.jpg	uploads/20261129_204625_raidas_20261129_204620_076902.jpg	2026-11-29 20:46:25	2026-11-29 20:46:25.419065
38	esp32-01	aman	0.2875	0.7125	0.5	mobilenetv2_aman_berisiko	20261129_204645_raidas_20261129_204640_324486.jpg	uploads/20261129_204645_raidas_20261129_204640_324486.jpg	2026-11-29 20:46:45	2026-11-29 20:46:45.708748
39	esp32-01	berisiko	0.8219	0.8219	0.5	mobilenetv2_aman_berisiko	20261129_204704_raidas_20261129_204658_998360.jpg	uploads/20261129_204704_raidas_20261129_204658_998360.jpg	2026-11-29 20:47:04	2026-11-29 20:47:04.375631
40	esp32-01	aman	0.3703	0.6297	0.5	mobilenetv2_aman_berisiko	20261129_204741_raidas_20261129_204736_463966.jpg	uploads/20261129_204741_raidas_20261129_204736_463966.jpg	2026-11-29 20:47:41	2026-11-29 20:47:41.768304
41	esp32-01	aman	0.1647	0.8353	0.5	mobilenetv2_aman_berisiko	20261129_204828_raidas_20261129_204823_145449.jpg	uploads/20261129_204828_raidas_20261129_204823_145449.jpg	2026-11-29 20:48:28	2026-11-29 20:48:28.470221
42	esp32-01	berisiko	0.7417	0.7417	0.5	mobilenetv2_aman_berisiko	20261130_134349_dwadadaw.jpeg	uploads/20261130_134349_dwadadaw.jpeg	2026-11-30 13:43:49	2026-11-30 13:43:49.996307
43	esp32-01	berisiko	0.7417	0.7417	0.5	mobilenetv2_aman_berisiko	20261130_135001_dwadadaw.jpeg	uploads/20261130_135001_dwadadaw.jpeg	2026-11-30 13:50:01	2026-11-30 13:50:01.287994
44	esp32-01	aman	0.2256	0.7744	0.5	mobilenetv2_aman_berisiko	20261130_135119_Cuplikan_layar_2026-11-26_082328.png	uploads/20261130_135119_Cuplikan_layar_2026-11-26_082328.png	2026-11-30 13:51:19	2026-11-30 13:51:19.588217
45	esp32-01	aman	0.3635	0.6365	0.5	mobilenetv2_aman_berisiko	20261130_140345_Cuplikan_layar_2026-11-26_084501.png	uploads/20261130_140345_Cuplikan_layar_2026-11-26_084501.png	2026-11-30 14:03:45	2026-11-30 14:03:45.981749
46	esp32-01	berisiko	0.7417	0.7417	0.5	mobilenetv2_aman_berisiko	20261130_140726_dwadadaw.jpeg	uploads/20261130_140726_dwadadaw.jpeg	2026-11-30 14:07:26	2026-11-30 14:07:27.044058
47	esp32-01	aman	0.2256	0.7744	0.5	mobilenetv2_aman_berisiko	20261130_141322_Cuplikan_layar_2026-11-26_082328.png	uploads/20261130_141322_Cuplikan_layar_2026-11-26_082328.png	2026-11-30 14:13:22	2026-11-30 14:13:22.427271
48	esp32-01	berisiko	0.9953	0.9953	0.5	mobilenetv2_aman_berisiko	20261130_142217_Screenshot_2026-11-28_220719.png	uploads/20261130_142217_Screenshot_2026-11-28_220719.png	2026-11-30 14:22:17	2026-11-30 14:22:17.37664
49	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261130_145916_titik4_010.jpg	uploads/20261130_145916_titik4_010.jpg	2026-11-30 14:59:16	2026-11-30 14:59:16.779674
50	esp32-01	aman	0.1225	0.8775	0.5	mobilenetv2_aman_berisiko	20261130_151031_titik4_000.jpg	uploads/20261130_151031_titik4_000.jpg	2026-11-30 15:10:31	2026-11-30 15:10:32.088429
51	esp32-01	aman	0.439	0.561	0.5	mobilenetv2_aman_berisiko	20261130_151720_IMG-20261129-WA0002.jpg	uploads/20261130_151720_IMG-20261129-WA0002.jpg	2026-11-30 15:17:20	2026-11-30 15:17:20.279494
52	esp32-01	aman	0.2256	0.7744	0.5	mobilenetv2_aman_berisiko	20261130_160048_Cuplikan_layar_2026-11-26_082328.png	uploads/20261130_160048_Cuplikan_layar_2026-11-26_082328.png	2026-11-30 16:00:48	2026-11-30 16:00:49.065912
53	esp32-01	aman	0.0075	0.9925	0.5	mobilenetv2_aman_berisiko	20261130_162348_titik4_025.jpg	uploads/20261130_162348_titik4_025.jpg	2026-11-30 16:23:48	2026-11-30 16:23:49.027912
54	esp32-01	berisiko	0.7417	0.7417	0.5	mobilenetv2_aman_berisiko	20261130_162716_dwadadaw.jpeg	uploads/20261130_162716_dwadadaw.jpeg	2026-11-30 16:27:16	2026-11-30 16:27:16.392947
55	esp32-01	aman	0.0075	0.9925	0.5	mobilenetv2_aman_berisiko	20261201_165356_titik4_025.jpg	uploads/20261201_165356_titik4_025.jpg	2026-12-01 16:53:56	2026-12-01 16:53:56.640817
56	esp32-01	berisiko	0.8998	0.8998	0.5	mobilenetv2_aman_berisiko	20261202_161404_Screenshot_2026-11-28_220524.png	uploads/20261202_161404_Screenshot_2026-11-28_220524.png	2026-12-02 16:14:04	2026-12-02 16:14:04.282504
57	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_162852_titik4_010.jpg	uploads/20261202_162852_titik4_010.jpg	2026-12-02 16:28:52	2026-12-02 16:28:52.854296
58	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_185814_20261202_162852_titik4_010.jpg	uploads/20261202_185814_20261202_162852_titik4_010.jpg	2026-12-02 18:58:14	2026-12-02 18:58:14.406921
59	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_185814_20261202_162852_titik4_010.jpg	http://127.0.0.1:8000/uploads/20261202_185814_20261202_162852_titik4_010.jpg	2026-12-02 18:58:14	2026-12-02 18:58:15.608039
60	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_185931_Drainase.jpeg	uploads/20261202_185931_Drainase.jpeg	2026-12-02 18:59:31	2026-12-02 18:59:31.625215
61	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_185931_Drainase.jpeg	http://127.0.0.1:8000/uploads/20261202_185931_Drainase.jpeg	2026-12-02 18:59:31	2026-12-02 18:59:32.50183
62	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191148_20261202_162852_titik4_010.jpg	uploads/20261202_191148_20261202_162852_titik4_010.jpg	2026-12-02 19:11:48	2026-12-02 19:11:48.753867
63	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191338_20261202_162852_titik4_010.jpg	uploads/20261202_191338_20261202_162852_titik4_010.jpg	2026-12-02 19:13:38	2026-12-02 19:13:38.22933
64	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191405_20261202_162852_titik4_010.jpg	uploads/20261202_191405_20261202_162852_titik4_010.jpg	2026-12-02 19:14:05	2026-12-02 19:14:05.84407
65	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191405_20261202_162852_titik4_010.jpg	http://192.168.100.25:8000/uploads/20261202_191405_20261202_162852_titik4_010.jpg	2026-12-02 19:14:05	2026-12-02 19:14:07.518203
66	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191532_20261202_162852_titik4_010.jpg	uploads/20261202_191532_20261202_162852_titik4_010.jpg	2026-12-02 19:15:32	2026-12-02 19:15:32.405793
67	esp32-01	aman	0.0056	0.9944	0.5	mobilenetv2_aman_berisiko	20261202_191532_20261202_162852_titik4_010.jpg	http://192.168.100.25:8000/uploads/20261202_191532_20261202_162852_titik4_010.jpg	2026-12-02 19:15:32	2026-12-02 19:15:33.000224
68	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_191715_Drainase.jpeg	uploads/20261202_191715_Drainase.jpeg	2026-12-02 19:17:15	2026-12-02 19:17:15.482304
69	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_191715_Drainase.jpeg	http://192.168.100.25:8000/uploads/20261202_191715_Drainase.jpeg	2026-12-02 19:17:15	2026-12-02 19:17:16.208753
70	esp32-01	aman	0.1225	0.8775	0.5	mobilenetv2_aman_berisiko	20261202_191749_titik4_000.jpg	uploads/20261202_191749_titik4_000.jpg	2026-12-02 19:17:49	2026-12-02 19:17:49.357924
71	esp32-01	aman	0.1225	0.8775	0.5	mobilenetv2_aman_berisiko	20261202_191749_titik4_000.jpg	http://192.168.100.25:8000/uploads/20261202_191749_titik4_000.jpg	2026-12-02 19:17:49	2026-12-02 19:17:49.957542
72	esp32-01	berisiko	0.9909	0.9909	0.5	mobilenetv2_aman_berisiko	20261202_191809_202602170833343622920.jpeg	uploads/20261202_191809_202602170833343622920.jpeg	2026-12-02 19:18:09	2026-12-02 19:18:09.811191
73	esp32-01	berisiko	0.9909	0.9909	0.5	mobilenetv2_aman_berisiko	20261202_191809_202602170833343622920.jpeg	http://192.168.100.25:8000/uploads/20261202_191809_202602170833343622920.jpeg	2026-12-02 19:18:09	2026-12-02 19:18:10.312811
74	esp32-01	berisiko	0.9803	0.9803	0.5	mobilenetv2_aman_berisiko	20261202_192654_selokan.jpeg	uploads/20261202_192654_selokan.jpeg	2026-12-02 19:26:54	2026-12-02 19:26:55.084757
75	esp32-01	berisiko	0.9803	0.9803	0.5	mobilenetv2_aman_berisiko	20261202_192654_selokan.jpeg	http://192.168.100.25:8000/uploads/20261202_192654_selokan.jpeg	2026-12-02 19:26:54	2026-12-02 19:26:56.155224
76	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_195108_Drainase.jpeg	uploads/20261202_195108_Drainase.jpeg	2026-12-02 19:51:08	2026-12-02 19:51:08.418725
77	esp32-01	aman	0.0097	0.9903	0.5	mobilenetv2_aman_berisiko	20261202_195108_Drainase.jpeg	http://192.168.100.25:8000/uploads/20261202_195108_Drainase.jpeg	2026-12-02 19:51:08	2026-12-02 19:51:09.195593
78	esp32-01	bersih	0.1452	0.8548	0.5	raidas_mobilenetv2_3class	20261203_163723_791b555d_IMG_20261203_083506.jpg	D:/RAIDAS/uploads/20261203_163723_791b555d_IMG_20261203_083506.jpg	2026-12-03 16:37:23	2026-12-03 16:37:23.457627
79	esp32-01	bersih	0.062	0.938	0.5	raidas_mobilenetv2_3class	20261203_163832_67a1a9e7_jfie.jpeg	D:/RAIDAS/uploads/20261203_163832_67a1a9e7_jfie.jpeg	2026-12-03 16:38:32	2026-12-03 16:38:32.508229
80	esp32-01	bersih	0.062	0.938	0.5	raidas_mobilenetv2_3class	20261203_165603_de877a3a_jfie.jpeg	D:/RAIDAS/uploads/20261203_165603_de877a3a_jfie.jpeg	2026-12-03 16:56:03	2026-12-03 16:56:04.081031
81	esp32-01	bersih	0.1395	0.8605	0.5	raidas_mobilenetv2_3class	20261203_165758_1d3d8d9d_IMG_20261203_080606.jpg	D:/RAIDAS/uploads/20261203_165758_1d3d8d9d_IMG_20261203_080606.jpg	2026-12-03 16:57:58	2026-12-03 16:57:58.964895
82	esp32-01	bersih	0.4868	0.5132	0.5	raidas_mobilenetv2_3class	20261203_165841_4b857989_IMG_20261203_080745.jpg	D:/RAIDAS/uploads/20261203_165841_4b857989_IMG_20261203_080745.jpg	2026-12-03 16:58:41	2026-12-03 16:58:41.479937
83	esp32-01	penuh	0.9947	0.778	0.5	raidas_mobilenetv2_3class	20261203_172124_86ae264e_IMG_20261203_080734.jpg	D:/RAIDAS/uploads/20261203_172124_86ae264e_IMG_20261203_080734.jpg	2026-12-03 17:21:24	2026-12-03 17:21:24.734575
84	esp32-01	kotor	0.9376	0.9003	0.5	raidas_mobilenetv2_3class	20261203_172259_5fdc483b_IMG_20261203_080606.jpg	D:/RAIDAS/uploads/20261203_172259_5fdc483b_IMG_20261203_080606.jpg	2026-12-03 17:22:59	2026-12-03 17:23:00.022327
85	esp32-01	kotor	0.9997	0.9002	0.5	raidas_mobilenetv2_3class	20261203_172324_c04afddb_jfie.jpeg	D:/RAIDAS/uploads/20261203_172324_c04afddb_jfie.jpeg	2026-12-03 17:23:24	2026-12-03 17:23:24.883529
86	esp32-01	bersih	0.0368	0.9632	0.5	raidas_mobilenetv2_3class	20261204_203029_82d6e7d7_raidas_20261204_203017_859299.jpg	D:/RAIDAS/uploads/20261204_203029_82d6e7d7_raidas_20261204_203017_859299.jpg	2026-12-04 20:30:29	2026-12-04 20:30:29.404198
87	esp32-01	bersih	0.0063	0.9937	0.5	raidas_mobilenetv2_3class	20261204_203845_68552a91_raidas_20261204_203840_074901.jpg	D:/RAIDAS/uploads/20261204_203845_68552a91_raidas_20261204_203840_074901.jpg	2026-12-04 20:38:45	2026-12-04 20:38:45.609744
88	esp32-01	bersih	0.0381	0.9619	0.5	raidas_mobilenetv2_3class	20261204_203929_3320bbc8_raidas_20261204_203924_447366.jpg	D:/RAIDAS/uploads/20261204_203929_3320bbc8_raidas_20261204_203924_447366.jpg	2026-12-04 20:39:29	2026-12-04 20:39:29.935462
89	esp32-01	bersih	0.022	0.978	0.5	raidas_mobilenetv2_3class	20261204_204002_e8d4e006_raidas_20261204_203956_630647.jpg	D:/RAIDAS/uploads/20261204_204002_e8d4e006_raidas_20261204_203956_630647.jpg	2026-12-04 20:40:02	2026-12-04 20:40:02.059287
90	esp32-01	bersih	0.252	0.748	0.5	raidas_mobilenetv2_3class	20261204_204024_ece6fb00_raidas_20261204_204019_546036.jpg	D:/RAIDAS/uploads/20261204_204024_ece6fb00_raidas_20261204_204019_546036.jpg	2026-12-04 20:40:24	2026-12-04 20:40:24.814701
91	esp32-01	bersih	0.0992	0.9008	0.5	raidas_mobilenetv2_3class	20261204_204051_570501af_raidas_20261204_204046_118454.jpg	D:/RAIDAS/uploads/20261204_204051_570501af_raidas_20261204_204046_118454.jpg	2026-12-04 20:40:51	2026-12-04 20:40:51.389458
92	esp32-01	bersih	0.0328	0.9672	0.5	raidas_mobilenetv2_3class	20261204_204125_69fbca07_raidas_20261204_204120_430617.jpg	D:/RAIDAS/uploads/20261204_204125_69fbca07_raidas_20261204_204120_430617.jpg	2026-12-04 20:41:25	2026-12-04 20:41:25.72941
93	esp32-01	bersih	0.0494	0.9506	0.5	raidas_mobilenetv2_3class	20261204_204221_8790e2cd_raidas_20261204_204216_465870.jpg	D:/RAIDAS/uploads/20261204_204221_8790e2cd_raidas_20261204_204216_465870.jpg	2026-12-04 20:42:21	2026-12-04 20:42:21.95545
94	esp32-01	bersih	0.0361	0.9639	0.5	raidas_mobilenetv2_3class	20261204_204257_dc4e8cc0_raidas_20261204_204251_758460.jpg	D:/RAIDAS/uploads/20261204_204257_dc4e8cc0_raidas_20261204_204251_758460.jpg	2026-12-04 20:42:57	2026-12-04 20:42:57.082809
95	esp32-01	bersih	0.0368	0.9632	0.5	raidas_mobilenetv2_3class	20261204_210951_4d488ec4_raidas_20261204_210945_184617.jpg	D:/RAIDAS/uploads/20261204_210951_4d488ec4_raidas_20261204_210945_184617.jpg	2026-12-04 21:09:51	2026-12-04 21:09:51.454577
96	esp32-01	bersih	0.1073	0.8927	0.5	raidas_mobilenetv2_3class	20261204_211033_38d230e8_raidas_20261204_211027_737162.jpg	D:/RAIDAS/uploads/20261204_211033_38d230e8_raidas_20261204_211027_737162.jpg	2026-12-04 21:10:33	2026-12-04 21:10:33.617382
97	esp32-01	kotor	0.9448	0.9322	0.5	raidas_mobilenetv2_3class	20261204_223657_62181f28_16372116211765130951.jpg	D:/RAIDAS/uploads/20261204_223657_62181f28_16372116211765130951.jpg	2026-12-04 22:36:57	2026-12-04 22:36:57.131892
98	esp32-01	penuh	0.9989	0.7868	0.5	raidas_mobilenetv2_3class	20261204_223810_1109ab36_IMG_20261203_080630.jpg	D:/RAIDAS/uploads/20261204_223810_1109ab36_IMG_20261203_080630.jpg	2026-12-04 22:38:10	2026-12-04 22:38:10.360577
99	esp32-01	penuh	0.9989	0.7868	0.5	raidas_mobilenetv2_3class	20261204_224210_fa88c4a5_IMG_20261203_080630.jpg	D:/RAIDAS/uploads/20261204_224210_fa88c4a5_IMG_20261203_080630.jpg	2026-12-04 22:42:10	2026-12-04 22:42:10.613827
100	esp32-01	bersih	0.0959	0.9041	0.5	raidas_mobilenetv2_3class	20261205_163907_a338247f_raidas_capture.jpg	D:/RAIDAS/uploads/20261205_163907_a338247f_raidas_capture.jpg	2026-12-05 16:39:07	2026-12-05 16:39:07.931254
101	esp32-01	bersih	0.0586	0.9414	0.5	raidas_mobilenetv2_3class	20261205_170311_6e4bad5e_raidas_capture.jpg	D:/RAIDAS/uploads/20261205_170311_6e4bad5e_raidas_capture.jpg	2026-12-05 17:03:11	2026-12-05 17:03:12.052916
102	esp32-01	bersih	0.0103	0.9897	0.5	raidas_mobilenetv2_3class	20261205_185639_7f1064e0_raidas_capture.jpg	D:/RAIDAS/uploads/20261205_185639_7f1064e0_raidas_capture.jpg	2026-12-05 18:56:39	2026-12-05 18:56:39.681231
103	esp32-01	bersih	0.1825	0.8175	0.5	raidas_mobilenetv2_3class	20261205_190952_36244bb2_raidas_capture.jpg	D:/RAIDAS/uploads/20261205_190952_36244bb2_raidas_capture.jpg	2026-12-05 19:09:52	2026-12-05 19:09:52.706703
104	esp32-01	bersih	0.0753	0.9247	0.5	raidas_mobilenetv2_3class	20261205_191146_47e48544_raidas_capture.jpg	D:/RAIDAS/uploads/20261205_191146_47e48544_raidas_capture.jpg	2026-12-05 19:11:46	2026-12-05 19:11:46.310157
\.


--
-- TOC entry 5164 (class 0 OID 16778)
-- Dependencies: 225
-- Data for Name: operator; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.operator (id_operator, nama_operator, username, password) FROM stdin;
1	Administrator RAIDAS	admin	$2y$12$/qs5K4A.BXRrRX9U1nbqLOnmfm9xG0oM.cGwVUAjEzc8zj2gZL4xW
\.


--
-- TOC entry 5170 (class 0 OID 16803)
-- Dependencies: 231
-- Data for Name: pemantauan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pemantauan (id_pemantauan, waktu_pemantauan, jenis_pemantauan, id_perangkat, id_permintaan, waktu_diterima) FROM stdin;
1	2026-11-15 14:31:03	Otomatis	1	\N	2026-11-15 14:31:03
2	2026-11-28 21:56:26	kamera_esp32-01	\N	\N	2026-11-28 21:56:26
3	2026-11-28 22:08:08	kamera_esp32-01	\N	\N	2026-11-28 22:08:08
4	2026-11-29 13:14:04	kamera_esp32-01	\N	\N	2026-11-29 13:14:04
5	2026-12-05 17:50:29	Otomatis	1	\N	2026-12-05 17:50:29
\.


--
-- TOC entry 5176 (class 0 OID 16829)
-- Dependencies: 237
-- Data for Name: penumpukan_sampah; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.penumpukan_sampah (id_penumpukan, jumlah_objek, tingkat_penumpukan, hasil_deteksi, confidence, id_gambar, prob_berisiko, nama_model) FROM stdin;
1	0	aman	aman (prob_berisiko=0.1617)	0.8383	1	\N	\N
2	0	aman	aman (prob_berisiko=0.0029)	0.9971	2	\N	\N
3	\N	berisiko	berisiko	0.8998	3	0.8998	mobilenetv2_aman_berisiko
\.


--
-- TOC entry 5166 (class 0 OID 16787)
-- Dependencies: 227
-- Data for Name: perangkat_iot; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.perangkat_iot (id_perangkat, nama_perangkat, jenis_perangkat, lokasi, status_perangkat) FROM stdin;
1	Mikrokontroler RAIDAS	mikrokontroler	Jl. Bau Massepe, Parepare	Aktif
\.


--
-- TOC entry 5168 (class 0 OID 16796)
-- Dependencies: 229
-- Data for Name: permintaan_gambar; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.permintaan_gambar (id_permintaan, waktu_permintaan, status_permintaan, id_operator, id_perangkat) FROM stdin;
1	2026-11-26 15:20:30.826511	dibatalkan	1	1
2	2026-11-28 19:17:48.996554	dibatalkan	1	1
3	2026-12-02 19:29:18.386961	dibatalkan	1	1
4	2026-12-04 17:07:14.795035	dibatalkan	1	1
5	2026-12-04 20:17:01.232931	dibatalkan	1	1
6	2026-12-04 20:28:30.669323	dibatalkan	1	1
7	2026-12-04 20:33:35.612521	dibatalkan	1	1
8	2026-12-04 20:36:14.445545	dibatalkan	1	1
9	2026-12-04 20:39:09.584316	dibatalkan	1	1
10	2026-12-04 20:43:20.285864	dibatalkan	1	1
11	2026-12-04 20:44:59.016966	dibatalkan	1	1
12	2026-12-04 20:45:20.771264	dibatalkan	1	1
13	2026-12-04 20:53:15.309415	dibatalkan	1	1
14	2026-12-04 21:03:50.513049	dibatalkan	1	1
15	2026-12-04 21:24:55.009207	dibatalkan	1	1
16	2026-12-04 21:32:34.016005	dibatalkan	1	1
17	2026-12-04 21:55:47.720653	dibatalkan	1	1
18	2026-12-04 21:59:51.045752	dibatalkan	1	1
19	2026-12-04 22:01:57.942394	dibatalkan	1	1
20	2026-12-04 22:02:23.534802	dibatalkan	1	1
21	2026-12-04 22:04:16.686239	dibatalkan	1	1
22	2026-12-04 22:06:36.006734	dibatalkan	1	1
23	2026-12-04 22:08:55.862081	dibatalkan	1	1
24	2026-12-04 22:11:38.733189	dibatalkan	1	1
25	2026-12-04 22:12:03.956902	dibatalkan	1	1
26	2026-12-04 22:35:51.996117	dibatalkan	1	1
27	2026-12-04 23:00:29.861913	dibatalkan	1	1
28	2026-12-04 23:37:31.709048	dibatalkan	1	1
29	2026-12-05 15:08:20.171241	dibatalkan	1	1
30	2026-12-05 15:51:33.854741	dibatalkan	1	1
31	2026-12-05 15:58:59.183481	dibatalkan	1	1
32	2026-12-05 16:01:10.528275	dibatalkan	1	1
33	2026-12-05 16:40:33.784244	dibatalkan	1	1
34	2026-12-05 17:01:44.674452	dibatalkan	1	1
35	2026-12-05 17:02:52.065959	dibatalkan	1	1
36	2026-12-05 17:03:04.260829	dibatalkan	1	1
37	2026-12-05 18:02:56.258759	dibatalkan	1	1
38	2026-12-05 18:02:57.224101	dibatalkan	1	1
39	2026-12-05 18:56:34.592076	dibatalkan	1	1
40	2026-12-05 19:08:44.629528	dibatalkan	1	1
41	2026-12-05 19:11:41.174167	menunggu	1	1
\.


--
-- TOC entry 5180 (class 0 OID 16911)
-- Dependencies: 241
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.sessions (id, user_id, ip_address, user_agent, payload, last_activity) FROM stdin;
ncDCB6qOhRU4W8VUgVTEmyySVc2f6pxhQBcAbU70	1	127.0.0.1	Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36	eyJfdG9rZW4iOiJTWUVBbTlwelloaklGYjRCZkNOcUdWSWZqQkNHbGdMYUtYZXdsUFJoIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwODBcL2ZpcmViYXNlXC90b2tlbiIsInJvdXRlIjoiZmlyZWJhc2UudG9rZW4ifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiNDgxNGVkMmJmNzdiMWNhYmJlZDg2MmJjYWZlMWI4MjFiNDkxMTE0YzhjNzlkNWZjNmViMTllMGJkNzhlNDNkNCJ9	1796479125
\.


--
-- TOC entry 5178 (class 0 OID 16837)
-- Dependencies: 239
-- Data for Name: status_kondisi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.status_kondisi (id_status, waktu_status, status_kondisi, keterangan, id_pemantauan, id_penumpukan) FROM stdin;
1	2026-11-15 14:31:03	Belum lengkap	Status air: TIDAK_VALID. Sensor ketinggian: TIDAK_VALID. Sensor kekeruhan: NORMAL. Pencahayaan: GELAP. Menunggu data sensor valid untuk klasifikasi.	1	\N
2	2026-12-05 17:50:29	Belum lengkap	Status air: BAHAYA. Sensor ketinggian: DI LUAR AREA PEMANTAUAN. Sensor kekeruhan: NORMAL. Pencahayaan: GELAP. Menunggu data sensor valid untuk klasifikasi.	5	\N
\.


--
-- TOC entry 5200 (class 0 OID 0)
-- Dependencies: 244
-- Name: camera_images_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.camera_images_id_seq', 1, false);


--
-- TOC entry 5201 (class 0 OID 0)
-- Dependencies: 234
-- Name: data_sensor_id_data_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.data_sensor_id_data_seq', 2, true);


--
-- TOC entry 5202 (class 0 OID 0)
-- Dependencies: 236
-- Name: gambar_id_gambar_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.gambar_id_gambar_seq', 3, true);


--
-- TOC entry 5203 (class 0 OID 0)
-- Dependencies: 242
-- Name: hasil_prediksi_cnn_id_prediksi_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.hasil_prediksi_cnn_id_prediksi_seq', 104, true);


--
-- TOC entry 5204 (class 0 OID 0)
-- Dependencies: 226
-- Name: operator_id_operator_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.operator_id_operator_seq', 1, true);


--
-- TOC entry 5205 (class 0 OID 0)
-- Dependencies: 232
-- Name: pemantauan_id_pemantauan_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pemantauan_id_pemantauan_seq', 5, true);


--
-- TOC entry 5206 (class 0 OID 0)
-- Dependencies: 238
-- Name: penumpukan_sampah_id_penumpukan_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.penumpukan_sampah_id_penumpukan_seq', 3, true);


--
-- TOC entry 5207 (class 0 OID 0)
-- Dependencies: 228
-- Name: perangkat_iot_id_perangkat_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.perangkat_iot_id_perangkat_seq', 1, true);


--
-- TOC entry 5208 (class 0 OID 0)
-- Dependencies: 230
-- Name: permintaan_gambar_id_permintaan_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.permintaan_gambar_id_permintaan_seq', 41, true);


--
-- TOC entry 5209 (class 0 OID 0)
-- Dependencies: 240
-- Name: status_kondisi_id_status_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.status_kondisi_id_status_seq', 2, true);


--
-- TOC entry 4998 (class 2606 OID 16963)
-- Name: camera_images camera_images_filename_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.camera_images
    ADD CONSTRAINT camera_images_filename_key UNIQUE (filename);


--
-- TOC entry 5000 (class 2606 OID 16961)
-- Name: camera_images camera_images_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.camera_images
    ADD CONSTRAINT camera_images_pkey PRIMARY KEY (id);


--
-- TOC entry 4982 (class 2606 OID 16847)
-- Name: data_sensor data_sensor_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.data_sensor
    ADD CONSTRAINT data_sensor_pkey PRIMARY KEY (id_data);


--
-- TOC entry 4984 (class 2606 OID 16849)
-- Name: gambar gambar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gambar
    ADD CONSTRAINT gambar_pkey PRIMARY KEY (id_gambar);


--
-- TOC entry 4996 (class 2606 OID 16942)
-- Name: hasil_prediksi_cnn hasil_prediksi_cnn_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.hasil_prediksi_cnn
    ADD CONSTRAINT hasil_prediksi_cnn_pkey PRIMARY KEY (id_prediksi);


--
-- TOC entry 4972 (class 2606 OID 16851)
-- Name: operator operator_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.operator
    ADD CONSTRAINT operator_pkey PRIMARY KEY (id_operator);


--
-- TOC entry 4974 (class 2606 OID 16853)
-- Name: operator operator_username_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.operator
    ADD CONSTRAINT operator_username_key UNIQUE (username);


--
-- TOC entry 4980 (class 2606 OID 16855)
-- Name: pemantauan pemantauan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemantauan
    ADD CONSTRAINT pemantauan_pkey PRIMARY KEY (id_pemantauan);


--
-- TOC entry 4986 (class 2606 OID 16857)
-- Name: penumpukan_sampah penumpukan_sampah_id_gambar_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penumpukan_sampah
    ADD CONSTRAINT penumpukan_sampah_id_gambar_key UNIQUE (id_gambar);


--
-- TOC entry 4988 (class 2606 OID 16859)
-- Name: penumpukan_sampah penumpukan_sampah_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penumpukan_sampah
    ADD CONSTRAINT penumpukan_sampah_pkey PRIMARY KEY (id_penumpukan);


--
-- TOC entry 4976 (class 2606 OID 16861)
-- Name: perangkat_iot perangkat_iot_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.perangkat_iot
    ADD CONSTRAINT perangkat_iot_pkey PRIMARY KEY (id_perangkat);


--
-- TOC entry 4978 (class 2606 OID 16863)
-- Name: permintaan_gambar permintaan_gambar_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.permintaan_gambar
    ADD CONSTRAINT permintaan_gambar_pkey PRIMARY KEY (id_permintaan);


--
-- TOC entry 4993 (class 2606 OID 16920)
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- TOC entry 4990 (class 2606 OID 16865)
-- Name: status_kondisi status_kondisi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_kondisi
    ADD CONSTRAINT status_kondisi_pkey PRIMARY KEY (id_status);


--
-- TOC entry 5001 (class 1259 OID 16964)
-- Name: idx_camera_images_captured_at; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_camera_images_captured_at ON public.camera_images USING btree (captured_at DESC);


--
-- TOC entry 4991 (class 1259 OID 16922)
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- TOC entry 4994 (class 1259 OID 16921)
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- TOC entry 5008 (class 2606 OID 16866)
-- Name: penumpukan_sampah fk_gambar_sampah; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penumpukan_sampah
    ADD CONSTRAINT fk_gambar_sampah FOREIGN KEY (id_gambar) REFERENCES public.gambar(id_gambar) ON DELETE CASCADE;


--
-- TOC entry 5002 (class 2606 OID 16871)
-- Name: permintaan_gambar fk_operator; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.permintaan_gambar
    ADD CONSTRAINT fk_operator FOREIGN KEY (id_operator) REFERENCES public.operator(id_operator) ON DELETE SET NULL;


--
-- TOC entry 5007 (class 2606 OID 16876)
-- Name: gambar fk_pemantauan_gambar; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.gambar
    ADD CONSTRAINT fk_pemantauan_gambar FOREIGN KEY (id_pemantauan) REFERENCES public.pemantauan(id_pemantauan) ON DELETE CASCADE;


--
-- TOC entry 5006 (class 2606 OID 16881)
-- Name: data_sensor fk_pemantauan_sensor; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.data_sensor
    ADD CONSTRAINT fk_pemantauan_sensor FOREIGN KEY (id_pemantauan) REFERENCES public.pemantauan(id_pemantauan) ON DELETE CASCADE;


--
-- TOC entry 5009 (class 2606 OID 16886)
-- Name: status_kondisi fk_pemantauan_status; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_kondisi
    ADD CONSTRAINT fk_pemantauan_status FOREIGN KEY (id_pemantauan) REFERENCES public.pemantauan(id_pemantauan) ON DELETE CASCADE;


--
-- TOC entry 5010 (class 2606 OID 16891)
-- Name: status_kondisi fk_penumpukan_status; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.status_kondisi
    ADD CONSTRAINT fk_penumpukan_status FOREIGN KEY (id_penumpukan) REFERENCES public.penumpukan_sampah(id_penumpukan) ON DELETE SET NULL;


--
-- TOC entry 5003 (class 2606 OID 16896)
-- Name: permintaan_gambar fk_perangkat; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.permintaan_gambar
    ADD CONSTRAINT fk_perangkat FOREIGN KEY (id_perangkat) REFERENCES public.perangkat_iot(id_perangkat) ON DELETE CASCADE;


--
-- TOC entry 5004 (class 2606 OID 16901)
-- Name: pemantauan fk_perangkat_pemantauan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemantauan
    ADD CONSTRAINT fk_perangkat_pemantauan FOREIGN KEY (id_perangkat) REFERENCES public.perangkat_iot(id_perangkat) ON DELETE CASCADE;


--
-- TOC entry 5005 (class 2606 OID 16906)
-- Name: pemantauan fk_permintaan_pemantauan; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pemantauan
    ADD CONSTRAINT fk_permintaan_pemantauan FOREIGN KEY (id_permintaan) REFERENCES public.permintaan_gambar(id_permintaan) ON DELETE SET NULL;


-- Completed on 2026-12-05 22:11:08

--
-- PostgreSQL database dump complete
--

\unrestrict R8ObP06A3r6t2AUDsAIGvoWkyHcQ5NcGaUgUCbfvgcm7ofeVO8ktVenKS0ZfSRn

