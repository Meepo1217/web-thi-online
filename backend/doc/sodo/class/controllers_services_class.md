classDiagram
    class AuthController {
        +showLogin() View
        +login(request) RedirectResponse
        +logout(request) RedirectResponse
        +showRegister() View
        +register(request) RedirectResponse
        +forgotPassword(request) RedirectResponse
        +resetPassword(request) RedirectResponse
    }

    class AuthService {
        +login(credentials) bool
        +register(data) User
        +sendResetLink(email) bool
        +resetPassword(data) bool
    }

    class UserController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(user) View
        +edit(user) View
        +update(request, user) RedirectResponse
        +destroy(user) RedirectResponse
        +changeRole(request, user) RedirectResponse
        +import(request) RedirectResponse
    }

    class UserService {
        +getAll(filters) LengthAwarePaginator
        +getById(id) User
        +create(data) User
        +update(user, data) User
        +delete(user) bool
        +changeRole(user, role) User
        +changePassword(user, oldPassword, newPassword) bool
        +importFromFile(file) int
    }

    class NotificationController {
        +index() View
        +store(request) RedirectResponse
        +markAsRead(notification) JsonResponse
        +markAllAsRead() JsonResponse
    }

    class NotificationService {
        +getByUser(user) Collection
        +send(user, title, content) Notification
        +sendToMany(userIds, title, content) void
        +markAsRead(notification) void
        +markAllAsRead(user) void
        +countUnread(user) int
    }

    class SubjectController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(subject) View
        +edit(subject) View
        +update(request, subject) RedirectResponse
        +destroy(subject) RedirectResponse
    }

    class SubjectService {
        +getAll() Collection
        +getById(id) Subject
        +create(data) Subject
        +update(subject, data) Subject
        +delete(subject) bool
    }

    class ChapterController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(chapter) View
        +edit(chapter) View
        +update(request, chapter) RedirectResponse
        +destroy(chapter) RedirectResponse
        +getBySubject(subject) JsonResponse
    }

    class ChapterService {
        +getBySubject(chapter) Collection
        +getById(id) Chapter
        +create(subject, data) Chapter
        +update(chapter, data) Chapter
        +delete(chapter) bool
    }

    class QuestionController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(question) View
        +edit(question) View
        +update(request, question) RedirectResponse
        +destroy(question) RedirectResponse
        +import(request) RedirectResponse
    }

    class AnswerController {
        +store(request) RedirectResponse
        +update(request, answer) RedirectResponse
        +destroy(answer) RedirectResponse
    }

    class QuestionService {
        +search(filters) LengthAwarePaginator
        +getById(id) Question
        +create(data) Question
        +update(question, data) Question
        +delete(question) bool
        +addAnswer(question, data) Answer
        +updateAnswer(answer, data) Answer
        +deleteAnswer(answer) bool
        +validateAnswers(answers) bool
        +countByChapterAndLevel(chapter, level) int
        +importFromFile(file) int
        +exportToFile(filters) string
    }

    class ExamController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(exam) View
        +edit(exam) View
        +update(request, exam) RedirectResponse
        +destroy(exam) RedirectResponse
        +publish(exam) RedirectResponse
        +close(exam) RedirectResponse
        +assignStudents(request, exam) RedirectResponse
    }

    class ExamCriteriaController {
        +index() View
        +store(request) RedirectResponse
        +update(request, exam) RedirectResponse
        +destroy(exam) RedirectResponse
    }

    class ExamService {
        +getAll(filters) LengthAwarePaginator
        +getById(id) Exam
        +create(data) Exam
        +update(exam, data) Exam
        +delete(exam) bool
        +publish(exam) Exam
        +close(exam) Exam
        +assignStudents(exam, studentIds) void
        +getAvailableForStudent(student) Collection
        +isOpen(exam) bool
        +addCriteria(exam, data) ExamCriteria
        +updateCriteria(criteria, data) ExamCriteria
        +deleteCriteria(criteria) bool
    }

    class ExamQuestionController {
        +index() View
        +create() View
        +store(request) RedirectResponse
        +show(user) View
        +edit(user) View
        +update(request, user) RedirectResponse
        +destroy(user) RedirectResponse
    }

    class ExamGeneratorService {
        +generate(exam) Collection
        +pickQuestions(criteria) Collection
        +validateCriteria(exam) bool
        +addQuestions(exam, questionIds) void
        +removeQuestion(exam, question) void
        +reorder(exam, order) void
    }

    class ExamResultController {
        +index() View
        +show(result) View
        +statistics(exam) View
        +export(exam) BinaryFileResponse
    }

    class ExamResultService {
        +getByExam(exam, filters) LengthAwarePaginator
        +getByStudent(student) Collection
        +getDetail(id) ExamResult
        +getStatistics(exam) array
        +exportToFile(exam) string
    }

    class DashboardController {
        +index() View
    }

    class StudentResultController {
        +index() View
        +show(result) View
    }

    class GradingService {
        +grade(result) ExamResult
        +gradeQuestion(studentAnswer) float
        +calculateTotalScore(result) float
        +isPassed(result) bool
    }

    class ExamViolationController {
        +index() View
        +show(result) View
        +handle(request, violation)
    }

    class ViolationService {
        +record(result, type, detail) ExamViolation
        +countByResult(result) int
        +getByExam(exam) Collection
        +shouldAutoSubmit(result) bool
        +handleViolation(result, data) ExamViolation
    }

    class StudentExamController {
        +index() View
        +show(exam) View
        +start(exam) RedirectResponse
        +take(result) View
        +submit(result) RedirectResponse
    }

    class ExamSessionService {
        +canStart(exam, student) bool
        +startExam(exam, student) ExamResult
        +buildResultQuestions(result) void
        +getRemainingTime(result) int
        +isTimeUp(result) bool
        +submit(result) ExamResult
        +autoSubmit(result) ExamResult
    }

    class StudentAnswerController {
        +save(request, result) JsonResponse
        +getAnswers(result) JsonResponse
    }

    class StudentAnswerService {
        +saveAnswer(result, question, answerId) StudentAnswer
        +getByResult(result) Collection
        +clearAnswer(result, question) bool
    }

    AuthController ..> AuthService
    UserController ..> UserService
    NotificationController ..> NotificationService
    SubjectController ..> SubjectService
    ChapterController ..> ChapterService
    QuestionController ..> QuestionService
    AnswerController ..> QuestionService
    ExamController ..> ExamService
    ExamCriteriaController ..> ExamService
    ExamQuestionController ..> ExamGeneratorService
    ExamResultController ..> ExamResultService
    DashboardController ..> ExamResultService
    DashboardController ..> SubjectService
    DashboardController ..> UserService
    StudentResultController ..> GradingService
    ExamViolationController ..> ViolationService
    StudentExamController ..> ExamSessionService
    StudentAnswerController ..> StudentAnswerService