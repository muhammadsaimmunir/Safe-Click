# SafeClick — Architectural & Behavioral UML Diagrams

All diagrams below use validated Mermaid syntax and correspond directly to `FR-01`–`FR-20` and the 10 modular monolith boundaries defined in [SYSTEM_ARCHITECTURE.md](SYSTEM_ARCHITECTURE.md).

---

## 1. Use-Case Diagram

```mermaid
flowchart LR
    Admin["Administrator"]
    Teacher["Teacher"]
    Student["Student"]
    Clock["Server UTC Clock"]

    subgraph SafeClickSystem["SafeClick Platform"]
        UC01["UC-01: Login, Logout & Password Reset"]
        UC02["UC-02: Manage Users & Roles"]
        UC03["UC-03: Manage Subjects, Topics, Classes & Groups"]
        UC04["UC-04: Manage Question Bank"]
        UC05["UC-05: Bulk Import Questions (CSV / XLSX)"]
        UC06["UC-06: Create & Configure Exams"]
        UC07["UC-07: Assign Exams"]
        UC08["UC-08: Start Attempt & Secure Exam Mode"]
        UC09["UC-09: Answer, Autosave & Reconnect"]
        UC10["UC-10: Handle 10s Fullscreen Interruption"]
        UC11["UC-11: Submit & Auto-Score MCQs"]
        UC12["UC-12: Review Attempt Activity Logs"]
        UC13["UC-13: Grade Written Answers & Recalculate"]
        UC14["UC-14: Release & View Results"]
        UC15["UC-15: Export Results (CSV / XLSX)"]
        UC16["UC-16: View Analytics & Audit Trail"]
    end

    Admin --> UC01
    Admin --> UC02
    Admin --> UC03
    Admin --> UC15
    Admin --> UC16

    Teacher --> UC01
    Teacher --> UC04
    Teacher --> UC05
    Teacher --> UC06
    Teacher --> UC07
    Teacher --> UC12
    Teacher --> UC13
    Teacher --> UC14
    Teacher --> UC15
    Teacher --> UC16

    Student --> UC01
    Student --> UC08
    Student --> UC09
    Student --> UC10
    Student --> UC11
    Student --> UC14

    Clock --> UC08
    Clock --> UC11
```

---

## 2. UML Class Diagrams (Core Strategy & Domain Boundaries)

### 2.1 Exam Selection, Attempt Snapshot & Objective Evaluation

```mermaid
classDiagram
    class ServerClockInterface {
        <<interface>>
        +nowUtc() DateTimeImmutable
    }
    class UtcServerClock {
        +nowUtc() DateTimeImmutable
    }
    ServerClockInterface <|.. UtcServerClock

    class QuestionSelectionStrategyInterface {
        <<interface>>
        +selectQuestions(ExamConfig config) QuestionVersion[]
    }
    class ManualSelectionStrategy {
        +selectQuestions(ExamConfig config) QuestionVersion[]
    }
    class RuleBasedRandomSelectionStrategy {
        +selectQuestions(ExamConfig config) QuestionVersion[]
    }
    QuestionSelectionStrategyInterface <|.. ManualSelectionStrategy
    QuestionSelectionStrategyInterface <|.. RuleBasedRandomSelectionStrategy

    class ObjectiveMarkingStrategyInterface {
        <<interface>>
        +score(QuestionVersion qv, Answer ans, ExamConfig cfg) float
    }
    class SingleChoiceMarkingStrategy {
        +score(QuestionVersion qv, Answer ans, ExamConfig cfg) float
    }
    class MultiSelectMarkingStrategy {
        +score(QuestionVersion qv, Answer ans, ExamConfig cfg) float
    }
    ObjectiveMarkingStrategyInterface <|.. SingleChoiceMarkingStrategy
    ObjectiveMarkingStrategyInterface <|.. MultiSelectMarkingStrategy

    class ExamBuilderService {
        -QuestionSelectionStrategyInterface selectionStrategy
        -AuditLoggerInterface auditLogger
        +createExam(Teacher actor, CreateExamDto dto) Exam
    }

    class AttemptInitializationService {
        -ServerClockInterface clock
        +startOrResume(User student, Exam exam) AttemptSessionDto
    }

    class AttemptSubmissionService {
        -ServerClockInterface clock
        -ObjectiveMarkingStrategyInterface markingStrategy
        -AuditLoggerInterface auditLogger
        +submit(User student, Attempt attempt, string trigger) Result
    }

    ExamBuilderService --> QuestionSelectionStrategyInterface
    AttemptInitializationService --> ServerClockInterface
    AttemptSubmissionService --> ServerClockInterface
    AttemptSubmissionService --> ObjectiveMarkingStrategyInterface
```

### 2.2 Imports, Exports & Audit Governance

```mermaid
classDiagram
    class QuestionImportParserInterface {
        <<interface>>
        +parse(string filePath) ParsedImportRow[]
    }
    class CsvQuestionImportParser {
        +parse(string filePath) ParsedImportRow[]
    }
    class XlsxQuestionImportParser {
        +parse(string filePath) ParsedImportRow[]
    }
    QuestionImportParserInterface <|.. CsvQuestionImportParser
    QuestionImportParserInterface <|.. XlsxQuestionImportParser

    class ReportExporterInterface {
        <<interface>>
        +export(ExamResultDataset data) StreamedResponse
    }
    class CsvReportExporter {
        +export(ExamResultDataset data) StreamedResponse
        -sanitizeFormulaCell(string val) string
    }
    class XlsxReportExporter {
        +export(ExamResultDataset data) StreamedResponse
    }
    ReportExporterInterface <|.. CsvReportExporter
    ReportExporterInterface <|.. XlsxReportExporter

    class AuditLoggerInterface {
        <<interface>>
        +log(int actorId, string action, string entityType, int entityId, array meta) void
    }
    class DatabaseAuditLogger {
        +log(int actorId, string action, string entityType, int entityId, array meta) void
    }
    AuditLoggerInterface <|.. DatabaseAuditLogger

    class QuestionImportService {
        -QuestionImportParserInterface parser
        -AuditLoggerInterface auditLogger
        +preview(UploadedFile file, User teacher) ImportPreviewDto
        +commit(ImportPreviewToken token, User teacher) ImportRecord
    }
    QuestionImportService --> QuestionImportParserInterface
    QuestionImportService --> AuditLoggerInterface
```

---

## 3. Sequence Diagrams

### 3.1 Authentication (`POST /login`)

```mermaid
sequenceDiagram
    actor User
    participant Browser
    participant AuthController
    participant RateLimiter
    participant AuthService
    participant DB as MySQL_DB
    participant AuditLogger

    User->>Browser: Enter email and password
    Browser->>AuthController: POST /login (CSRF token, email, password)
    AuthController->>RateLimiter: Check email and IP throttle bucket
    alt Limit Exceeded
        RateLimiter-->>Browser: HTTP 429 Too Many Requests
    else Within Limit
        AuthController->>AuthService: attemptLogin(email, password)
        AuthService->>DB: SELECT user WHERE email = ?
        DB-->>AuthService: User record (password_hash, status, role)
        AuthService->>AuthService: Verify password_hash and status == active
        alt Invalid or Inactive
            AuthService->>RateLimiter: Increment failure counter
            AuthService->>AuditLogger: log(login_failed_or_lockout)
            AuthService-->>Browser: 422 Generic invalid credentials
        else Valid Active User
            AuthService->>RateLimiter: Clear failure counter
            AuthService->>Browser: Regenerate session ID and set Secure HttpOnly cookie
            AuthService->>AuditLogger: log(user_logged_in)
            AuthService-->>Browser: 302 Redirect to Role Dashboard
        end
    end
```

### 3.2 Exam Creation (`POST /teacher/exams`)

```mermaid
sequenceDiagram
    actor Teacher
    participant ExamController
    participant ExamPolicy
    participant ExamBuilderService
    participant SelectionStrategy
    participant DB as MySQL_DB
    participant AuditLogger

    Teacher->>ExamController: POST /teacher/exams (config, rules, question_ids)
    ExamController->>ExamPolicy: authorize(create, Exam)
    ExamController->>ExamBuilderService: createExam(teacher, dto)
    ExamBuilderService->>SelectionStrategy: selectQuestions(rules or manual IDs)
    SelectionStrategy->>DB: Query active question_versions matching topic and difficulty
    DB-->>SelectionStrategy: Eligible QuestionVersions
    alt Pool Shortfall
        SelectionStrategy-->>ExamBuilderService: InsufficientQuestionsException
        ExamBuilderService-->>ExamController: 422 Validation Error with shortfall count
    else Pool Satisfied
        ExamBuilderService->>DB: BEGIN TRANSACTION
        ExamBuilderService->>DB: INSERT exams (UTC start_at, end_at, settings_json)
        ExamBuilderService->>DB: INSERT exam_selection_rules and exam_questions (pinned question_version_id)
        ExamBuilderService->>DB: COMMIT
        ExamBuilderService->>AuditLogger: log(exam_created)
        ExamBuilderService-->>ExamController: Exam created
        ExamController-->>Teacher: 302 / 201 Exam Builder Summary
    end
```

### 3.3 Starting an Attempt (`POST /student/exams/{id}/start` & `GET /attempts/{id}/questions`)

```mermaid
sequenceDiagram
    actor Student
    participant Browser
    participant AttemptController
    participant AttemptInitService
    participant Clock as UtcServerClock
    participant DB as MySQL_DB

    Student->>Browser: Confirm instructions and click Start Exam
    Browser->>Browser: Request Fullscreen API on user gesture
    Browser->>AttemptController: POST /student/exams/{id}/start
    AttemptController->>AttemptInitService: startOrResume(student, exam)
    AttemptInitService->>Clock: nowUtc()
    AttemptInitService->>DB: BEGIN TRANSACTION
    AttemptInitService->>DB: Verify exam_assignment, published status, and UTC window
    AttemptInitService->>DB: SELECT attempts FOR UPDATE WHERE exam_id and student_id
    alt Existing Unexpired in_progress Attempt
        AttemptInitService-->>AttemptController: Resume existing attempt_id
    else Attempt Limit Exhausted or Window Closed
        AttemptInitService-->>AttemptController: 403 / 409 Access Denied
    else Eligible for New Attempt
        AttemptInitService->>DB: INSERT attempts (started_at=nowUtc, effective_end_at, status=in_progress)
        AttemptInitService->>DB: Shuffle exam questions and options; INSERT attempt_questions & attempt_option_orders
        AttemptInitService->>DB: COMMIT
        AttemptInitService-->>AttemptController: Attempt created
    end
    Browser->>AttemptController: GET /attempts/{id}/questions
    AttemptController->>DB: Fetch attempt_questions, options, and saved answers
    Note over AttemptController,Browser: DTO strips is_correct and explanation (BR-02)
    AttemptController-->>Browser: Questions JSON + server remaining_seconds + saved answers
```

### 3.4 Answer Autosave (`POST /attempts/{id}/answers`)

```mermaid
sequenceDiagram
    actor Student
    participant ExamJS
    participant AutosaveController
    participant AutosaveService
    participant Clock as UtcServerClock
    participant DB as MySQL_DB

    Student->>ExamJS: Select MCQ option or type written answer
    ExamJS->>AutosaveController: POST /attempts/{id}/answers (question_id, answer, client_seq)
    AutosaveController->>AutosaveService: saveAnswer(student, attemptId, payload)
    AutosaveService->>Clock: nowUtc()
    AutosaveService->>DB: SELECT attempt WHERE id = ? (check student_id, status=in_progress)
    alt Unauthorized or Not Active
        AutosaveService-->>AutosaveController: 403 / 409 Attempt Closed
    else Server Time Past effective_end_at + grace
        AutosaveService-->>AutosaveController: 409 Deadline Expired (trigger finalize)
    else Active Attempt Within Deadline
        AutosaveService->>DB: INSERT/UPDATE answers WHERE attempt_id and question_id AND client_seq > existing_client_seq
        Note over AutosaveService,DB: Monotonic client_seq prevents stale out-of-order writes
        DB-->>AutosaveService: Saved UTC timestamp
        AutosaveService-->>ExamJS: 200 OK (saved_at_utc, server_remaining_seconds)
    end
```

### 3.5 Attempt Submission (`POST /attempts/{id}/submit`)

```mermaid
sequenceDiagram
    actor Student
    participant SubmitController
    participant SubmissionService
    participant Clock as UtcServerClock
    participant EvalService as ObjectiveEvalService
    participant DB as MySQL_DB

    Student->>SubmitController: POST /attempts/{id}/submit (or timer expiry trigger)
    SubmitController->>SubmissionService: submit(student, attemptId)
    SubmissionService->>Clock: nowUtc()
    SubmissionService->>DB: BEGIN TRANSACTION
    SubmissionService->>DB: SELECT attempt FOR UPDATE WHERE id = ?
    alt Already Finalized (submitted or auto_submitted)
        SubmissionService->>DB: COMMIT
        SubmissionService-->>SubmitController: Return existing Result idempotently (BR-06)
    else Active in_progress Attempt
        SubmissionService->>DB: UPDATE attempts SET status, submitted_at = nowUtc
        SubmissionService->>EvalService: evaluateObjective(attempt)
        EvalService->>DB: Score MCQ answers against question_versions & question_options
        EvalService-->>SubmissionService: objective_score and has_written_questions
        SubmissionService->>DB: INSERT results (UNIQUE attempt_id; written_score=NULL if pending_review)
        SubmissionService->>DB: COMMIT
        SubmissionService-->>SubmitController: 200 Confirmation & Summary
    end
```

### 3.6 Written Grading (`POST /teacher/answers/{id}/grade`)

```mermaid
sequenceDiagram
    actor Teacher
    participant GradingController
    participant GradingService
    participant RecalcService as ResultRecalcService
    participant DB as MySQL_DB
    participant AuditLogger

    Teacher->>GradingController: POST /teacher/answers/{id}/grade (marks, feedback_text)
    GradingController->>GradingService: gradeWrittenAnswer(teacher, answerId, marks, feedback)
    GradingService->>DB: Verify teacher owns exam and 0 <= marks <= question_version.marks
    GradingService->>DB: BEGIN TRANSACTION
    GradingService->>DB: UPDATE answers SET awarded_marks = ?
    GradingService->>DB: UPSERT teacher_feedback (answer_id, teacher_id, marks, feedback_text)
    GradingService->>RecalcService: recalculateAttemptResult(attempt_id)
    RecalcService->>DB: Sum objective + written marks; update total_score, percentage, pass_status
    alt All Written Questions Scored
        RecalcService->>DB: UPDATE attempts SET status = graded
    end
    GradingService->>DB: COMMIT
    GradingService->>AuditLogger: log(written_answer_graded)
    GradingService-->>GradingController: 200 Updated score summary
```

### 3.7 Result Release (`POST /teacher/exams/{id}/release`)

```mermaid
sequenceDiagram
    actor Teacher
    participant ReleaseController
    participant ReleaseService
    participant DB as MySQL_DB
    participant AuditLogger
    actor Student

    Teacher->>ReleaseController: POST /teacher/exams/{id}/release
    ReleaseController->>ReleaseService: releaseExamResults(teacher, examId)
    ReleaseService->>DB: Verify teacher owns exam
    ReleaseService->>DB: UPDATE results SET released_at = UTC_TIMESTAMP() WHERE exam_id and graded
    ReleaseService->>AuditLogger: log(results_released)
    ReleaseService-->>Teacher: 200 Results released count
    Student->>ReleaseController: GET /student/results
    ReleaseController->>DB: SELECT results WHERE student_id = auth_id AND released_at IS NOT NULL
    ReleaseController-->>Student: Released score, pass/fail, and teacher feedback
```

---

## 4. Activity Diagrams

### 4.1 Teacher Workflow

```mermaid
flowchart TD
    Start([Teacher Logs In]) --> QBank{Need Questions?}
    QBank -->|Manual| CreateQ["Create MCQ or Written Question"]
    QBank -->|Bulk| ImportCSV["Download Template & Upload CSV/XLSX"]
    ImportCSV --> Preview["Review Validation Preview & Errors"]
    Preview --> CommitQ["Commit Valid Questions"]
    CreateQ --> BuildExam["Configure Exam (Window, Duration, Rules, Selection)"]
    CommitQ --> BuildExam
    BuildExam --> Assign["Assign Exam to Classes / Groups / Students"]
    Assign --> Monitor["Monitor Attempts & Activity Logs"]
    Monitor --> CheckWritten{Has Written Questions?}
    CheckWritten -->|Yes| GradeWritten["Grade Written Responses & Add Feedback"]
    CheckWritten -->|No| Release["Release Results to Students"]
    GradeWritten --> Release
    Release --> ExportAnalytics["View Chart.js Analytics & Export CSV/XLSX"]
    ExportAnalytics --> End([Done])
```

### 4.2 Student Workflow

```mermaid
flowchart TD
    Start([Student Logs In]) --> ViewExams["View Assigned Exams on Dashboard"]
    ViewExams --> CheckAvail{Within UTC Window & Attempts Remaining?}
    CheckAvail -->|No| Blocked["View Upcoming / Closed / Exhausted Status"]
    CheckAvail -->|Yes| ReadInst["Read Exam Instructions & Technical Requirements"]
    ReadInst --> ClickStart["Confirm Readiness & Click Start Exam"]
    ClickStart --> RequestFS["Request Fullscreen & Load Frozen Attempt"]
    RequestFS --> ExamLoop["Answer Questions (Periodic & Change Autosave)"]
    ExamLoop --> EventCheck{Fullscreen Exited?}
    EventCheck -->|Yes| Overlay["Log Event + Show 10s Locked Interruption Overlay"]
    Overlay --> ReturnFS["Click Return to Fullscreen Button"]
    ReturnFS --> ExamLoop
    EventCheck -->|No| NetCheck{Connection Lost?}
    NetCheck -->|Yes| QueueLocal["Queue Changes Locally & Retry on Reconnect"]
    QueueLocal --> ExamLoop
    NetCheck -->|No| SubmitCheck{Submit Clicked or Server Timer Expired?}
    SubmitCheck -->|No| ExamLoop
    SubmitCheck -->|Yes| Finalize["Transactional Finalize & Auto-Score MCQs"]
    Finalize --> WaitRelease["View Confirmation (Wait for Teacher Release if Pending)"]
    WaitRelease --> ViewResult["View Released Score & Feedback"]
    ViewResult --> End([Done])
```

---

## 5. State Diagrams

### 5.1 Exam Lifecycle

```mermaid
stateDiagram-v2
    [*] --> draft: Teacher creates exam
    draft --> published: Teacher publishes (has >= 1 question)
    published --> active: UTC now >= start_at
    active --> closed: UTC now >= end_at or Teacher closes early
    closed --> archived: Teacher archives completed exam
    draft --> archived: Teacher archives unused draft
    archived --> [*]
```

### 5.2 Attempt & Evaluation Lifecycle

```mermaid
stateDiagram-v2
    [*] --> in_progress: Student starts eligible attempt
    in_progress --> submitted: Student confirms submit before effective_end_at
    in_progress --> auto_submitted: Server timer expires or cron sweeps expired attempt
    submitted --> pending_review: Contains ungraded written questions
    auto_submitted --> pending_review: Contains ungraded written questions
    submitted --> graded: MCQ-only attempt auto-scored
    auto_submitted --> graded: MCQ-only attempt auto-scored
    pending_review --> graded: Teacher grades all written questions
    graded --> released: Teacher releases results (or auto-release enabled)
    released --> [*]
```
