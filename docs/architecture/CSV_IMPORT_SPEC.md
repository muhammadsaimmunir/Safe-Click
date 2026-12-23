# SafeClick — Question Bank CSV Import & Multi-Select Marking Specification

## 1. Backward-Compatible CSV Import Template (`FR-06`)

### Mandatory Original Columns (Complete Documentation §8.1)
| Column | Required | Validation Rule | Example |
| :--- | :---: | :--- | :--- |
| `subject` | Yes | Non-empty string (`<= 120` chars); matched case-insensitively or created if absent | `Computer Science` |
| `domain` | Yes | Non-empty string (`<= 120` chars) under `subject` | `Programming` |
| `topic` | Yes | Non-empty string (`<= 150` chars) under `domain` | `PHP Basics` |
| `difficulty` | Yes | `Easy`, `Medium`, or `Hard` (case-insensitive) | `Medium` |
| `question_text` | Yes | Non-empty UTF-8 question stem (`<= 10000` chars) | `Which symbol starts a PHP variable?` |
| `option_a` | MCQ only | Required for `single_mcq` / `multi_mcq` | `$` |
| `option_b` | MCQ only | Required for `single_mcq` / `multi_mcq` (at least 2 non-empty options `A`–`F`) | `#` |
| `option_c` | Optional | Optional option text (`option_c`..`option_f` supported) | `@` |
| `option_d` | Optional | Optional option text | `&` |
| `correct_option` | MCQ only | Single letter (`A`–`F`) for `single_mcq`; comma-separated letters (`A,C`) for `multi_mcq`; blank for written types | `A` |
| `marks` | Yes | Numeric `> 0` and `<= 1000` | `1` |
| `explanation` | Optional | Post-release explanation text | `PHP variables begin with a dollar sign.` |

### Backward-Compatible Additional Columns (Optional)
If omitted from an original 12-column CSV, SafeClick applies safe defaults (`question_type = single_mcq`):
- `question_type`: `single_mcq` (default), `multi_mcq`, `short_answer`, or `long_answer`
- `rubric_text`: Optional grading rubric guidance for `short_answer` / `long_answer`
- `tags`: Comma-separated tags (e.g., `php,variables,basics`)
- `source`: Source attribution (must be teacher-owned, open-licensed, or authorized source; e.g., `Teacher-authored`)

### Security, Encoding & Duplicate Controls
- Stored strictly outside `public/` under `storage/app/private/imports/`.
- Max file size `5 MB`; extension `.csv` / `.txt` (or `.xlsx` only when `PhpSpreadsheet` is installed); UTF-8 validated (BOM stripped safely).
- Duplicates detected both **within the uploaded file** and **against the teacher's existing active questions** using normalized `(topic_id, type, body)` SHA-256 hash.
- Invalid rows are never silently imported; the teacher sees a preview of valid rows and row-level error details before confirming atomic commit.

---

## 2. Multi-Select MCQ (`multi_mcq`) Marking Specification (`FR-05`, `FR-15`)
- **Creation / Import Rule**: `multi_mcq` must have `2..6` options and at least `1` correct option (typically `>= 2`).
- **Evaluation Rule (All-or-Nothing Exact Match)**:
  - Full `marks` awarded **if and only if** the set of student-selected `question_option_id` values matches the exact set of `is_correct = true` options.
  - Any missing correct option or extra incorrect option scores `0` (or applies configured `negative_marking_ratio * marks` if negative marking is enabled on the exam).
  - Unanswered `multi_mcq` receives `0` penalty.
