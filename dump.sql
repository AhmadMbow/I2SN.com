--
-- PostgreSQL database dump
--

-- Dumped from database version 10.23
-- Dumped by pg_dump version 10.23

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: statut_presence; Type: TYPE; Schema: public; Owner: afjqtuev
--

CREATE TYPE public.statut_presence AS ENUM (
    'present',
    'absent'
);


ALTER TYPE public.statut_presence OWNER TO afjqtuev;

SET default_tablespace = '';

SET default_with_oids = false;

--
-- Name: annonces; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.annonces (
    id integer NOT NULL,
    titre character varying(255) NOT NULL,
    contenu text NOT NULL,
    date_publication timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


ALTER TABLE public.annonces OWNER TO afjqtuev;

--
-- Name: annonces_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.annonces_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.annonces_id_seq OWNER TO afjqtuev;

--
-- Name: annonces_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.annonces_id_seq OWNED BY public.annonces.id;


--
-- Name: emplois; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.emplois (
    id integer NOT NULL,
    jour character varying(20),
    filiere_id integer,
    niveau_id integer,
    creneau1 integer DEFAULT 0,
    creneau2 integer DEFAULT 0,
    creneau3 integer DEFAULT 0,
    creneau4 integer DEFAULT 0,
    semestre_id integer
);


ALTER TABLE public.emplois OWNER TO afjqtuev;

--
-- Name: emplois_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.emplois_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.emplois_id_seq OWNER TO afjqtuev;

--
-- Name: emplois_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.emplois_id_seq OWNED BY public.emplois.id;


--
-- Name: etudiants; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.etudiants (
    id integer NOT NULL,
    user_id integer NOT NULL,
    filiere_id integer NOT NULL,
    niveau_id integer NOT NULL
);


ALTER TABLE public.etudiants OWNER TO afjqtuev;

--
-- Name: etudiants_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.etudiants_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.etudiants_id_seq OWNER TO afjqtuev;

--
-- Name: etudiants_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.etudiants_id_seq OWNED BY public.etudiants.id;


--
-- Name: filieres; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.filieres (
    id integer NOT NULL,
    nom character varying(100)
);


ALTER TABLE public.filieres OWNER TO afjqtuev;

--
-- Name: filieres_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.filieres_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.filieres_id_seq OWNER TO afjqtuev;

--
-- Name: filieres_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.filieres_id_seq OWNED BY public.filieres.id;


--
-- Name: matiere_filiere_niveau; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.matiere_filiere_niveau (
    id integer NOT NULL,
    matiere_id integer NOT NULL,
    filiere_id integer NOT NULL,
    niveau_id integer NOT NULL
);


ALTER TABLE public.matiere_filiere_niveau OWNER TO afjqtuev;

--
-- Name: matiere_filiere_niveau_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.matiere_filiere_niveau_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.matiere_filiere_niveau_id_seq OWNER TO afjqtuev;

--
-- Name: matiere_filiere_niveau_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.matiere_filiere_niveau_id_seq OWNED BY public.matiere_filiere_niveau.id;


--
-- Name: matieres; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.matieres (
    id integer NOT NULL,
    nom character varying(100),
    filiere_id integer,
    niveau_id integer
);


ALTER TABLE public.matieres OWNER TO afjqtuev;

--
-- Name: matieres_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.matieres_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.matieres_id_seq OWNER TO afjqtuev;

--
-- Name: matieres_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.matieres_id_seq OWNED BY public.matieres.id;


--
-- Name: messages; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.messages (
    id integer NOT NULL,
    sender_id integer,
    receiver_filiere_id integer,
    receiver_niveau_id integer,
    titre character varying(255),
    contenu text,
    fichier_pdf character varying(255),
    date_envoi timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    lu boolean DEFAULT false,
    expiration_date timestamp without time zone
);


ALTER TABLE public.messages OWNER TO afjqtuev;

--
-- Name: messages_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.messages_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.messages_id_seq OWNER TO afjqtuev;

--
-- Name: messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.messages_id_seq OWNED BY public.messages.id;


--
-- Name: niveaux; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.niveaux (
    id integer NOT NULL,
    code character varying(50)
);


ALTER TABLE public.niveaux OWNER TO afjqtuev;

--
-- Name: niveaux_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.niveaux_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.niveaux_id_seq OWNER TO afjqtuev;

--
-- Name: niveaux_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.niveaux_id_seq OWNED BY public.niveaux.id;


--
-- Name: notes; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.notes (
    id integer NOT NULL,
    etudiant_id integer,
    matiere_id integer,
    semestre_id integer,
    note numeric(5,2),
    date_saisie timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE public.notes OWNER TO afjqtuev;

--
-- Name: notes_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.notes_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.notes_id_seq OWNER TO afjqtuev;

--
-- Name: notes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.notes_id_seq OWNED BY public.notes.id;


--
-- Name: presences; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.presences (
    id integer NOT NULL,
    etudiant_id integer NOT NULL,
    matiere_id integer NOT NULL,
    date date NOT NULL,
    statut public.statut_presence NOT NULL
);


ALTER TABLE public.presences OWNER TO afjqtuev;

--
-- Name: presences_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.presences_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.presences_id_seq OWNER TO afjqtuev;

--
-- Name: presences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.presences_id_seq OWNED BY public.presences.id;


--
-- Name: prof_matieres; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.prof_matieres (
    id integer NOT NULL,
    professeur_id integer,
    matiere_id integer
);


ALTER TABLE public.prof_matieres OWNER TO afjqtuev;

--
-- Name: prof_matieres_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.prof_matieres_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.prof_matieres_id_seq OWNER TO afjqtuev;

--
-- Name: prof_matieres_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.prof_matieres_id_seq OWNED BY public.prof_matieres.id;


--
-- Name: semestres; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.semestres (
    id integer NOT NULL,
    nom character varying(50)
);


ALTER TABLE public.semestres OWNER TO afjqtuev;

--
-- Name: semestres_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.semestres_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.semestres_id_seq OWNER TO afjqtuev;

--
-- Name: semestres_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.semestres_id_seq OWNED BY public.semestres.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: afjqtuev
--

CREATE TABLE public.users (
    id integer NOT NULL,
    nom character varying(100),
    prenom character varying(100),
    email character varying(150),
    username character varying(100),
    password character varying(255),
    role character varying(20)
);


ALTER TABLE public.users OWNER TO afjqtuev;

--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: afjqtuev
--

CREATE SEQUENCE public.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER TABLE public.users_id_seq OWNER TO afjqtuev;

--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: afjqtuev
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: annonces id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.annonces ALTER COLUMN id SET DEFAULT nextval('public.annonces_id_seq'::regclass);


--
-- Name: emplois id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.emplois ALTER COLUMN id SET DEFAULT nextval('public.emplois_id_seq'::regclass);


--
-- Name: etudiants id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.etudiants ALTER COLUMN id SET DEFAULT nextval('public.etudiants_id_seq'::regclass);


--
-- Name: filieres id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.filieres ALTER COLUMN id SET DEFAULT nextval('public.filieres_id_seq'::regclass);


--
-- Name: matiere_filiere_niveau id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matiere_filiere_niveau ALTER COLUMN id SET DEFAULT nextval('public.matiere_filiere_niveau_id_seq'::regclass);


--
-- Name: matieres id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matieres ALTER COLUMN id SET DEFAULT nextval('public.matieres_id_seq'::regclass);


--
-- Name: messages id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.messages ALTER COLUMN id SET DEFAULT nextval('public.messages_id_seq'::regclass);


--
-- Name: niveaux id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.niveaux ALTER COLUMN id SET DEFAULT nextval('public.niveaux_id_seq'::regclass);


--
-- Name: notes id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.notes ALTER COLUMN id SET DEFAULT nextval('public.notes_id_seq'::regclass);


--
-- Name: presences id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.presences ALTER COLUMN id SET DEFAULT nextval('public.presences_id_seq'::regclass);


--
-- Name: prof_matieres id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.prof_matieres ALTER COLUMN id SET DEFAULT nextval('public.prof_matieres_id_seq'::regclass);


--
-- Name: semestres id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.semestres ALTER COLUMN id SET DEFAULT nextval('public.semestres_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: annonces; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.annonces (id, titre, contenu, date_publication, created_at) FROM stdin;
1	Ouverture du site	Le site est enfin disponible pour les étudiants de l'I2SN!	2025-07-15 11:39:27.25071	2025-07-15 11:39:27.25071
2	Cours Java	C'est le début des cours en java	2025-07-16 09:22:48.524993	2025-07-16 09:22:48.524993
3	Thiebo	Bienvenue	2025-07-21 05:17:04.955905	2025-07-21 05:17:04.955905
\.


--
-- Data for Name: emplois; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.emplois (id, jour, filiere_id, niveau_id, creneau1, creneau2, creneau3, creneau4, semestre_id) FROM stdin;
2	mardi	1	2	0	0	0	0	\N
3	lundi	2	1	0	0	0	0	\N
8	vendredi	1	4	0	1	0	1	\N
1	lundi	1	1	0	2	0	0	\N
4	lundi	1	4	2	0	1	0	\N
5	mardi	1	4	0	0	2	0	\N
6	mercredi	1	4	0	0	2	0	\N
7	jeudi	1	4	1	1	0	1	\N
9	vendredi	1	1	1	0	0	0	\N
10	Mardi	1	1	0	1	2	0	\N
\.


--
-- Data for Name: etudiants; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.etudiants (id, user_id, filiere_id, niveau_id) FROM stdin;
1	11	1	1
3	13	1	4
2	10	1	1
4	16	1	4
7	19	1	1
\.


--
-- Data for Name: filieres; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.filieres (id, nom) FROM stdin;
1	Informatique
2	MPCI
3	PC
\.


--
-- Data for Name: matiere_filiere_niveau; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.matiere_filiere_niveau (id, matiere_id, filiere_id, niveau_id) FROM stdin;
1	1	1	1
2	1	1	4
3	2	1	1
4	2	2	1
\.


--
-- Data for Name: matieres; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.matieres (id, nom, filiere_id, niveau_id) FROM stdin;
1	Physique Mr Mbow	\N	\N
2	Physique Mr Dieng	\N	\N
\.


--
-- Data for Name: messages; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.messages (id, sender_id, receiver_filiere_id, receiver_niveau_id, titre, contenu, fichier_pdf, date_envoi, lu, expiration_date) FROM stdin;
1	12	1	1	Service secret	faite les exercices	msg_68767d88e1831.pdf	2025-07-15 12:10:48.925121	t	\N
2	12	1	4	projet	A rendre avant le 12 Août!!!	msg_68776d40c11e3.pdf	2025-07-16 05:13:36.793304	f	\N
3	12	1	1	Test 123	bonjour	msg_6877917657ca5.pdf	2025-07-16 07:48:06.361589	t	2025-07-17 11:48:06
4	14	2	4	Cours physique	Faites les exercices	msg_6877b14256146.pdf	2025-07-16 10:03:46.354643	f	2025-07-23 14:03:46
\.


--
-- Data for Name: niveaux; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.niveaux (id, code) FROM stdin;
1	L1
2	L2
3	L3
4	M1
5	M2
\.


--
-- Data for Name: notes; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.notes (id, etudiant_id, matiere_id, semestre_id, note, date_saisie) FROM stdin;
2	13	1	1	14.00	2025-07-16 05:59:16.589501
5	11	2	1	14.00	2025-07-16 10:04:45.419405
14	10	1	1	10.00	2025-07-17 19:56:25.784258
17	11	1	1	10.00	2025-07-17 20:17:15.472661
\.


--
-- Data for Name: presences; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.presences (id, etudiant_id, matiere_id, date, statut) FROM stdin;
1	1	1	2025-07-17	absent
2	2	1	2025-07-17	present
4	4	1	2025-07-17	absent
9	1	1	2025-07-19	absent
10	3	1	2025-07-18	present
8	4	1	2025-07-18	absent
5	1	1	2025-07-18	present
6	2	1	2025-07-18	absent
17	3	1	2025-07-21	present
18	4	1	2025-07-21	absent
\.


--
-- Data for Name: prof_matieres; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.prof_matieres (id, professeur_id, matiere_id) FROM stdin;
3	14	2
5	12	1
6	20	1
\.


--
-- Data for Name: semestres; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.semestres (id, nom) FROM stdin;
1	Semestre 1
2	Semestre 2
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: afjqtuev
--

COPY public.users (id, nom, prenom, email, username, password, role) FROM stdin;
9	Mbow	Ahmad	papaahmadmbow@gmail.com	ahmadmbow	$2y$10$XDzKmwZVq1hzbV.ElBj72.BEBe2UGYlRjMKMY4c54KZ7swD5JPUgy	admin
11	Ndongo	lamine	lamine@gmail.com	lamine	$2y$10$XLC/FFs7CNv9lW/xM4eU/uHQr4Kxb7cGGk23yxZx85WsSO5isozb2	student
13	DIENG	Astou	asdieng.elc@gmail.com	Astou DIENG	$2y$10$dyIcDLpX9tE6F7FxlXvDuO/FRHWi0EP1v0vBgOrmF4RLShiOLElNC	student
3	Tendeng	Francine	secretaire@gmail.com	secretaire	$2y$10$UfX3TqvNaSLU8GGevdFx6.Dvi/8VMHgRiYaIq.XbCvirXdr6ujmX6	secretary
15	Secretaire2@gmail.com	Secretaire2@gmail.com	Secretaire2@gmail.com	Secretaire2@gmail.com	$2y$10$QgYkGYc40fhcMrD3WoOuxeKge6Cz44.K5GVbvKvDKXTvFGeNefjUC	secretary
10	Cisse	Malang	malang@gmail.com	malang	$2y$10$valJ35mVJYWzbPTsSF6tTenPxZlAgl5RG8gul.5recbra9YcmIyq.	student
16	Kandji	Adja	Adja@I2SN.com	Adja@I2SN.com	$2y$10$ch.T25b1Un3p.UWa62CsM.quqkQdTxzytnbxp7xJ9zgjHT96a7n8G	student
14	Dieng	Professeur Moustapha	MoustaphaDieng@I2SN.com	MoustaphaDieng	$2y$10$cRdaQ5dqAw4/TfKdhhyZeuEy3J3bDwbEjjbo.8/LI.syUktsJYsQi	teacher
17	Absence3	Test	test.absence3@example.com	testabsence3	motdepassehash	student
12	Mbow	Professeur Babacar	bbmbow@gmail.com	Babacar	$2y$10$/kH0DDtxup6Z1fw/CCf5eurlXVXItr0bLOiSUGuID8pJSrdfalMmS	teacher
18	AbsenceTest	Eleve	absence.eleve@example.com	absencetest	motdepassehash	student
19	NDONGO	Dame	ndongodame03@gmail.com	DAME	$2y$10$aCqURMyAuC83jIqFPmk9E.RXLWtmFS0.xNrm98xHQKxTg03IDOW52	student
20	NDONGO	Modou	ndongomodou03@gmail.com	MODOU	$2y$10$1vl6LmfkLPBwuxb5fkCIz.lJBfbXGZGT21e7wF1pBQab5Ce60ElpS	teacher
\.


--
-- Name: annonces_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.annonces_id_seq', 3, true);


--
-- Name: emplois_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.emplois_id_seq', 10, true);


--
-- Name: etudiants_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.etudiants_id_seq', 7, true);


--
-- Name: filieres_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.filieres_id_seq', 3, true);


--
-- Name: matiere_filiere_niveau_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.matiere_filiere_niveau_id_seq', 4, true);


--
-- Name: matieres_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.matieres_id_seq', 2, true);


--
-- Name: messages_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.messages_id_seq', 4, true);


--
-- Name: niveaux_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.niveaux_id_seq', 5, true);


--
-- Name: notes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.notes_id_seq', 17, true);


--
-- Name: presences_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.presences_id_seq', 20, true);


--
-- Name: prof_matieres_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.prof_matieres_id_seq', 6, true);


--
-- Name: semestres_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.semestres_id_seq', 2, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: afjqtuev
--

SELECT pg_catalog.setval('public.users_id_seq', 20, true);


--
-- Name: annonces annonces_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.annonces
    ADD CONSTRAINT annonces_pkey PRIMARY KEY (id);


--
-- Name: emplois emplois_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.emplois
    ADD CONSTRAINT emplois_pkey PRIMARY KEY (id);


--
-- Name: etudiants etudiants_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.etudiants
    ADD CONSTRAINT etudiants_pkey PRIMARY KEY (id);


--
-- Name: filieres filieres_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.filieres
    ADD CONSTRAINT filieres_pkey PRIMARY KEY (id);


--
-- Name: matiere_filiere_niveau matiere_filiere_niveau_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matiere_filiere_niveau
    ADD CONSTRAINT matiere_filiere_niveau_pkey PRIMARY KEY (id);


--
-- Name: matieres matieres_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matieres
    ADD CONSTRAINT matieres_pkey PRIMARY KEY (id);


--
-- Name: messages messages_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.messages
    ADD CONSTRAINT messages_pkey PRIMARY KEY (id);


--
-- Name: niveaux niveaux_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.niveaux
    ADD CONSTRAINT niveaux_pkey PRIMARY KEY (id);


--
-- Name: notes notes_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.notes
    ADD CONSTRAINT notes_pkey PRIMARY KEY (id);


--
-- Name: presences presences_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.presences
    ADD CONSTRAINT presences_pkey PRIMARY KEY (id);


--
-- Name: presences presences_unique_etudiant_matiere_date; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.presences
    ADD CONSTRAINT presences_unique_etudiant_matiere_date UNIQUE (etudiant_id, matiere_id, date);


--
-- Name: prof_matieres prof_matieres_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.prof_matieres
    ADD CONSTRAINT prof_matieres_pkey PRIMARY KEY (id);


--
-- Name: semestres semestres_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.semestres
    ADD CONSTRAINT semestres_pkey PRIMARY KEY (id);


--
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_key; Type: CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_key UNIQUE (username);


--
-- Name: emplois emplois_filiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.emplois
    ADD CONSTRAINT emplois_filiere_id_fkey FOREIGN KEY (filiere_id) REFERENCES public.filieres(id);


--
-- Name: emplois emplois_niveau_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.emplois
    ADD CONSTRAINT emplois_niveau_id_fkey FOREIGN KEY (niveau_id) REFERENCES public.niveaux(id);


--
-- Name: etudiants fk_etudiant_filiere; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.etudiants
    ADD CONSTRAINT fk_etudiant_filiere FOREIGN KEY (filiere_id) REFERENCES public.filieres(id) ON DELETE CASCADE;


--
-- Name: etudiants fk_etudiant_niveau; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.etudiants
    ADD CONSTRAINT fk_etudiant_niveau FOREIGN KEY (niveau_id) REFERENCES public.niveaux(id) ON DELETE CASCADE;


--
-- Name: etudiants fk_etudiant_user; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.etudiants
    ADD CONSTRAINT fk_etudiant_user FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: matiere_filiere_niveau matiere_filiere_niveau_filiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matiere_filiere_niveau
    ADD CONSTRAINT matiere_filiere_niveau_filiere_id_fkey FOREIGN KEY (filiere_id) REFERENCES public.filieres(id);


--
-- Name: matiere_filiere_niveau matiere_filiere_niveau_matiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matiere_filiere_niveau
    ADD CONSTRAINT matiere_filiere_niveau_matiere_id_fkey FOREIGN KEY (matiere_id) REFERENCES public.matieres(id);


--
-- Name: matiere_filiere_niveau matiere_filiere_niveau_niveau_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matiere_filiere_niveau
    ADD CONSTRAINT matiere_filiere_niveau_niveau_id_fkey FOREIGN KEY (niveau_id) REFERENCES public.niveaux(id);


--
-- Name: matieres matieres_filiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matieres
    ADD CONSTRAINT matieres_filiere_id_fkey FOREIGN KEY (filiere_id) REFERENCES public.filieres(id);


--
-- Name: matieres matieres_niveau_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.matieres
    ADD CONSTRAINT matieres_niveau_id_fkey FOREIGN KEY (niveau_id) REFERENCES public.niveaux(id);


--
-- Name: messages messages_receiver_filiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.messages
    ADD CONSTRAINT messages_receiver_filiere_id_fkey FOREIGN KEY (receiver_filiere_id) REFERENCES public.filieres(id);


--
-- Name: messages messages_receiver_niveau_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.messages
    ADD CONSTRAINT messages_receiver_niveau_id_fkey FOREIGN KEY (receiver_niveau_id) REFERENCES public.niveaux(id);


--
-- Name: messages messages_sender_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.messages
    ADD CONSTRAINT messages_sender_id_fkey FOREIGN KEY (sender_id) REFERENCES public.users(id);


--
-- Name: notes notes_etudiant_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.notes
    ADD CONSTRAINT notes_etudiant_id_fkey FOREIGN KEY (etudiant_id) REFERENCES public.users(id);


--
-- Name: notes notes_matiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.notes
    ADD CONSTRAINT notes_matiere_id_fkey FOREIGN KEY (matiere_id) REFERENCES public.matieres(id);


--
-- Name: notes notes_semestre_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.notes
    ADD CONSTRAINT notes_semestre_id_fkey FOREIGN KEY (semestre_id) REFERENCES public.semestres(id);


--
-- Name: presences presences_etudiant_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.presences
    ADD CONSTRAINT presences_etudiant_id_fkey FOREIGN KEY (etudiant_id) REFERENCES public.etudiants(id);


--
-- Name: presences presences_matiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.presences
    ADD CONSTRAINT presences_matiere_id_fkey FOREIGN KEY (matiere_id) REFERENCES public.matieres(id);


--
-- Name: prof_matieres prof_matieres_matiere_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.prof_matieres
    ADD CONSTRAINT prof_matieres_matiere_id_fkey FOREIGN KEY (matiere_id) REFERENCES public.matieres(id);


--
-- Name: prof_matieres prof_matieres_professeur_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: afjqtuev
--

ALTER TABLE ONLY public.prof_matieres
    ADD CONSTRAINT prof_matieres_professeur_id_fkey FOREIGN KEY (professeur_id) REFERENCES public.users(id);


--
-- Name: TABLE annonces; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.annonces TO afjqtuev_admin;


--
-- Name: SEQUENCE annonces_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.annonces_id_seq TO afjqtuev_admin;


--
-- Name: TABLE emplois; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.emplois TO afjqtuev_admin;


--
-- Name: SEQUENCE emplois_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.emplois_id_seq TO afjqtuev_admin;


--
-- Name: TABLE etudiants; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.etudiants TO afjqtuev_admin;


--
-- Name: SEQUENCE etudiants_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.etudiants_id_seq TO afjqtuev_admin;


--
-- Name: TABLE filieres; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.filieres TO afjqtuev_admin;


--
-- Name: SEQUENCE filieres_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.filieres_id_seq TO afjqtuev_admin;


--
-- Name: TABLE matiere_filiere_niveau; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.matiere_filiere_niveau TO afjqtuev_admin;


--
-- Name: TABLE matieres; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.matieres TO afjqtuev_admin;


--
-- Name: SEQUENCE matieres_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.matieres_id_seq TO afjqtuev_admin;


--
-- Name: TABLE messages; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.messages TO afjqtuev_admin;


--
-- Name: SEQUENCE messages_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.messages_id_seq TO afjqtuev_admin;


--
-- Name: TABLE niveaux; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.niveaux TO afjqtuev_admin;


--
-- Name: SEQUENCE niveaux_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.niveaux_id_seq TO afjqtuev_admin;


--
-- Name: TABLE notes; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.notes TO afjqtuev_admin;


--
-- Name: SEQUENCE notes_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.notes_id_seq TO afjqtuev_admin;


--
-- Name: TABLE presences; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT SELECT,INSERT,DELETE,UPDATE ON TABLE public.presences TO afjqtuev_admin;


--
-- Name: SEQUENCE presences_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.presences_id_seq TO afjqtuev_admin;


--
-- Name: TABLE prof_matieres; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.prof_matieres TO afjqtuev_admin;


--
-- Name: SEQUENCE prof_matieres_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.prof_matieres_id_seq TO afjqtuev_admin;


--
-- Name: TABLE semestres; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.semestres TO afjqtuev_admin;


--
-- Name: SEQUENCE semestres_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.semestres_id_seq TO afjqtuev_admin;


--
-- Name: TABLE users; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON TABLE public.users TO afjqtuev_admin;


--
-- Name: SEQUENCE users_id_seq; Type: ACL; Schema: public; Owner: afjqtuev
--

GRANT ALL ON SEQUENCE public.users_id_seq TO afjqtuev_admin;


--
-- PostgreSQL database dump complete
--

