# Instructor & Examiner Manual — Greg & Co. CyberLab Examination Centre

**Audience:** Instructors, Assessors & Second-Assessor Moderators  
**Menu Entry:** Top Bar → `Examination Centre`

## 1. Authoring in the 22-Type Question Bank
1. Open **Examination Centre → Question Bank** (`/exams/questions`).
2. Author questions across all 22 supported types (Single MCQ, Multiple-Response with partial credit, True/False, Short Answer, Fill in the Blank, Numerical with tolerance, Matching, Ordering, Drag-and-Drop Classification, Image Labeling, Image Hotspot, Scenario, Reading Passage, Essay, Code Interpretation, Simulated Terminal, Network Topology, Packet Analysis, Security Log Analysis, CyberChef Recipe, Practical Lab Task, Document & Evidence Submission).
3. Manage workflow states (`draft` → `under_review` → `approved` → `published` → `archived`). Every edit appends an immutable revision to `exam_question_versions`.

## 2. Greg CSV Bulk Import & Export
1. Select **Greg CSV Bulk Import** in Question Bank.
2. Upload or paste UTF-8 CSV matching the required header:
   `exam_title,duration_minutes,category,subject_name,question_text,option_1,option_2,option_3,option_4,correct_option_index,points,image_path,reading_passage`
3. Click **1. Validate & Preview CSV** to inspect row-specific errors (`correct_option_index` 1–4 validation, empty fields) and duplicate detection before clicking **2. Commit Valid Questions**.

## 3. Building Hybrid, Practical & CyberChef Examinations
- In **Examination Builder** (`/exams/builder`), attach `theory`, `practical`, and `cyberchef` sections.
- Practical Lab and CyberChef examination tasks launch isolated exam-only sessions with hints disabled; ordinary practice sessions cannot count toward examination scores.
- CyberChef questions accept alternative valid operation sequences whenever deterministic execution produces the expected output.

## 4. Manual Rubric Grading, Blind Marking & Moderation
1. Open **Examination Centre → Manual Grading** (`/exams/grading`) to score essays and evidence submissions. When `blind_marking` is enabled on the exam, candidate names are masked as `BLIND-CANDIDATE-<UID>`.
2. Open **Examination Centre → Examination Moderation** (`/exams/moderation`) to conduct second-assessor verification with mandatory written justification and optional immediate approval/release.

## 5. Question & Psychometric Analysis
- Visit **Examination Centre → Question Analysis** (`/exams/analysis`) to review topic mastery and compare author-assigned difficulty against observed difficulty (`p-value %`). Observe the automatic small-sample caution banner whenever `n < 15`.
