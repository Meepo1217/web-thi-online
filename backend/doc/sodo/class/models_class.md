classDiagram
    class User {
        -int id
        -string name
        -string email
        -string password
        -string role
        -string studentCode
        -string phone
        -string avatar
        -string status
        -datetime email_verified_at
        -datetime created_at
        -datetime updated_at
        -string gender
    }

    class Notification {
        -int id
        -int user_id
        -string type
        -string title
        -text content
        -boolean is_read
        -float created_at
    }

    class Subject {
        -int id
        -string code
        -string name
        -text description
        -datetime created_at
        -datetime updated_at
    }

    class Chapter {
        -int id
        -int subject_id
        -string name
    }

    class Exam {
        -int id
        -int subject_id
        -string title
        -text description
        -int duration
        -int total_questions
        -float pass_score
        -datetime start_time
        -datetime end_time
        -int max_attempts
        -boolean visibility
        -string access_code
        -boolean shuffle_questions
        -boolean shuffle_answers
        -string status
        -int max_violations
        -boolean auto_submit_on_violation
        -int created_by
        -datetime created_at
        -datetime updated_at
    }

    class ExamCriteria {
        -int id
        -int chapter_id
        -int exam_id
        -string difficulty
        -int quantity
    }

    class Question {
        -int id
        -int subject_id
        -int chapter_id
        -text content
        -string type
        -string difficulty
        -string image
        -string explanation
        -int created_by
        -string status
        -datetime created_at
        -datetime updated_at
    }

    class Answer {
        -int id
        -int question_id
        -text content
        -boolean is_correct
        -int order
    }

    class ExamQuestion {
        -int id
        -int exam_id
        -int question_id
        -float score
        -int order
    }

    class ExamResult {
        -int id
        -int exam_id
        -int user_id
        -int attempt_number
        -float score
        -string status
        -datetime started_at
        -datetime submitted_at
        -string ip_address
        -int tab_switch_count
    }

    class ExamViolations {
        -int id
        -int exam_result_id
        -string type
        -string detail
        -datetime occurred_at
    }

    class ExamResultQuestion {
        -int id
        -int exam_result_id
        -int question_id
        -float score
        -int order
    }

    class StudentAnswer {
        -int id
        -int answer_id
        -int question_id
        -int exam_result_id
        -text essay_content
        -boolean is_correct
        -float score_earned
    }

    class StudentAnswerDetail {
        +int id
        +int studentAnswerId
        +int answerId
    }

    User "1" --> "0..*" Notification
    User "1" --> "0..*" Exam : created_by
    User "1" --> "0..*" Question : created_by
    User "1" --> "0..*" ExamResult

    Subject "1" --> "0..*" Exam
    Subject "1" --> "0..*" Chapter
    Subject "1" --> "0..*" Question

    Chapter "1" --> "0..*" Question
    Chapter "1" --> "0..*" ExamCriteria

    Exam "1" --> "0..*" ExamCriteria
    Exam "1" --> "0..*" ExamQuestion
    Exam "1" --> "0..*" ExamResult

    Question "1" --> "0..*" ExamQuestion
    Question "1" --> "0..*" ExamResultQuestion
    Question "1" --> "0..*" StudentAnswer
    Question "1" --> "0..*" Answer

    ExamResult "1" --> "0..*" ExamViolations
    ExamResult "1" --> "0..*" ExamResultQuestion
    ExamResult "1" --> "0..*" StudentAnswer

    StudentAnswer "1" --> "0..*" StudentAnswerDetail
    Answer "1" --> "0..*" StudentAnswer
    Answer "1" --> "0..*" StudentAnswerDetail