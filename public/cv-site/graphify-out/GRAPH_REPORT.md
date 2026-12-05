# Graph Report - cv-site  (2026-10-29)

## Corpus Check
- Corpus is ~7,796 words - fits in a single context window. You may not need a graph.

## Summary
- 47 nodes · 47 edges · 10 communities (5 shown, 2 thin omitted)
- Extraction: 85% EXTRACTED · 15% INFERRED · 0% AMBIGUOUS · INFERRED: 7 edges (avg confidence: 0.92)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Stack QA Servitel
- Educacion y empresas
- Tipos de prueba
- Automatizacion y proyecto QA
- Pruebas y bases de datos
- Seguridad (OWASP)
- JavaScript

## God Nodes (most connected - your core abstractions)
1. `Jose Julio Bohorquez Delgado` - 12 edges
2. `Analista QA / QA Tester` - 8 edges
3. `Servitelecomunicaciones S.A.S. (Servitel)` - 8 edges
4. `QA Portfolio: flujo de solicitud de crédito` - 7 edges
5. `Alianza Temporales` - 4 edges
6. `The Jungle Media` - 3 edges
7. `Postman` - 3 edges
8. `Selenium` - 3 edges
9. `Newman` - 2 edges
10. `SQL` - 2 edges

## Surprising Connections (you probably didn't know these)
- `Analista QA / QA Tester` --conceptually_related_to--> `Pruebas unitarias caja blanca y negra`  [INFERRED]
  cv/analista-qa/full.html → cv/analista-qa/full.html  _Bridges community 2 → community 5_
- `Jose Julio Bohorquez Delgado` --references--> `Alianza Temporales`  [EXTRACTED]
  cv/analista-qa/full.html → cv/analista-qa/full.html  _Bridges community 1 → community 0_
- `Jose Julio Bohorquez Delgado` --references--> `The Jungle Media`  [EXTRACTED]
  cv/analista-qa/full.html → cv/analista-qa/full.html  _Bridges community 1 → community 5_
- `Jose Julio Bohorquez Delgado` --references--> `QA Portfolio: flujo de solicitud de crédito`  [EXTRACTED]
  cv/analista-qa/full.html → cv/analista-qa/full.html  _Bridges community 1 → community 3_
- `Jose Julio Bohorquez Delgado` --conceptually_related_to--> `Analista QA / QA Tester`  [EXTRACTED]
  cv/analista-qa/full.html → cv/analista-qa/full.html  _Bridges community 1 → community 2_

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Stack QA en Servitel (Genesys/Postman/SQL/Selenium)** — cv_analista_qa_full_servitel, cv_analista_qa_full_genesys_cloud, cv_analista_qa_full_postman, cv_analista_qa_full_postgresql, cv_analista_qa_full_selenium [EXTRACTED 1.00]
- **Stack del proyecto QA de crédito** — cv_analista_qa_full_proyecto_qa_credito, cv_analista_qa_full_playwright, cv_analista_qa_full_page_object_model, cv_analista_qa_full_gherkin_bdd, cv_analista_qa_full_newman, cv_analista_qa_full_k6 [EXTRACTED 1.00]

## Communities (10 total, 2 thin omitted)

### Community 0 - "Stack QA Servitel"
Cohesion: 0.24
Nodes (10): Alianza Temporales, APIs REST, Cloud (AWS, Azure, Google Cloud), Genesys Cloud CX, GLPI, Postman, Python, Selenium (+2 more)

### Community 1 - "Educacion y empresas"
Cohesion: 0.25
Nodes (8): Agenxi, Tecnólogo en ADSO - SENA, Ciberseguridad - Google/Coursera, MinTIC/OEA, Ingeniería de Sistemas - Universidad del Tolima, Bootcamp Full Stack - Oracle Next Education + Alura Latam, Esri Colombia, Ingenios SAS, Jose Julio Bohorquez Delgado

### Community 2 - "Tipos de prueba"
Cohesion: 0.29
Nodes (7): Diseño de casos de prueba, Pruebas exploratorias, Pruebas funcionales, Pruebas de integración, Pruebas de regresión, Analista QA / QA Tester, Scrum / Kanban

### Community 3 - "Automatizacion y proyecto QA"
Cohesion: 0.29
Nodes (7): CI/CD (GitHub Actions), Gherkin / BDD, k6, Newman, Page Object Model, Playwright, QA Portfolio: flujo de solicitud de crédito

### Community 5 - "Pruebas y bases de datos"
Cohesion: 0.50
Nodes (4): Pruebas unitarias caja blanca y negra, The Jungle Media, PostgreSQL, SQL

## Knowledge Gaps
- **25 isolated node(s):** `Agenxi`, `Ingenios SAS`, `Esri Colombia`, `Playwright`, `Page Object Model` (+20 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 32 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **2 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Jose Julio Bohorquez Delgado` connect `Educacion y empresas` to `Stack QA Servitel`, `Tipos de prueba`, `Automatizacion y proyecto QA`, `Pruebas y bases de datos`?**
  _High betweenness centrality (0.440) - this node is a cross-community bridge._
- **Why does `Analista QA / QA Tester` connect `Tipos de prueba` to `Educacion y empresas`, `Pruebas y bases de datos`?**
  _High betweenness centrality (0.195) - this node is a cross-community bridge._
- **Why does `Servitelecomunicaciones S.A.S. (Servitel)` connect `Stack QA Servitel` to `Educacion y empresas`, `Pruebas y bases de datos`?**
  _High betweenness centrality (0.181) - this node is a cross-community bridge._
- **Are the 7 inferred relationships involving `Analista QA / QA Tester` (e.g. with `Pruebas unitarias caja blanca y negra` and `Diseño de casos de prueba`) actually correct?**
  _`Analista QA / QA Tester` has 7 INFERRED edges - model-reasoned connections that need verification._
- **What connects `Agenxi`, `Ingenios SAS`, `Esri Colombia` to the rest of the system?**
  _25 weakly-connected nodes found - possible documentation gaps or missing edges._