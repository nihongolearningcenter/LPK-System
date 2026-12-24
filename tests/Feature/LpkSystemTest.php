<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Certificate;
use App\Models\ClassRoom;
use App\Models\Grade;
use App\Models\Program;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LpkSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $instructor;
    protected User $student;
    protected Program $program;
    protected ClassRoom $classRoom;
    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic users
        $this->admin = User::factory()->create([
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->instructor = User::factory()->create([
            'role'      => 'instructor',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create([
            'role'      => 'student',
            'is_active' => true,
        ]);

        // Program & Subject & Class
        $this->program = Program::create([
            'name'        => 'Program Bahasa Jepang Reguler N5-N4',
            'slug'        => 'reguler-n5-n4',
            'type'        => 'jlpt_n5',
            'description' => 'Program intensif persiapan kerja dan magang ke Jepang',
            'price'       => 3500000,
            'is_active'   => true,
        ]);

        $this->subject = Subject::create([
            'program_id' => $this->program->id,
            'name'       => 'Tata Bahasa Jepang N5',
            'code'       => 'BUNPO-N5',
            'is_active'  => true,
        ]);

        $this->classRoom = ClassRoom::create([
            'program_id'    => $this->program->id,
            'instructor_id' => $this->instructor->id,
            'name'          => 'Kelas Sakura 2026',
            'code'          => 'SAKURA-01',
            'status'        => 'ongoing',
            'start_date'    => now()->toDateString(),
        ]);

        // Attach student to class
        $this->classRoom->students()->attach($this->student->id, [
            'status'    => 'active',
            'joined_at' => now(),
        ]);

        // Create paid payment for test student
        \App\Models\Payment::create([
            'invoice_number' => 'INV-TEST-0001',
            'student_id'     => $this->student->id,
            'class_id'       => $this->classRoom->id,
            'description'    => 'Biaya Uji Sistem',
            'amount'         => 1500000,
            'amount_paid'    => 1500000,
            'status'         => 'paid',
            'paid_at'        => now(),
        ]);
    }

    public function test_admin_can_access_grading_and_store_grades(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.nilai.index', [
            'class_id'   => $this->classRoom->id,
            'subject_id' => $this->subject->id,
        ]));

        $response->assertStatus(200);

        // Store grade
        $postResponse = $this->actingAs($this->admin)->post(route('admin.nilai.store'), [
            'class_id'   => $this->classRoom->id,
            'subject_id' => $this->subject->id,
            'grades'     => [
                [
                    'student_id'        => $this->student->id,
                    'score_attendance'  => 95,
                    'score_assignments' => 90,
                    'score_midterm'     => 85,
                    'score_final'       => 90,
                    'notes'             => 'Siswa sangat rajin',
                ],
            ],
        ]);

        $postResponse->assertRedirect();

        $this->assertDatabaseHas('grades', [
            'class_id'    => $this->classRoom->id,
            'subject_id'  => $this->subject->id,
            'student_id'  => $this->student->id,
            'grade_letter'=> 'A',
        ]);
    }

    public function test_admin_can_create_class(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.kelas.store'), [
            'program_id'    => $this->program->id,
            'instructor_id' => $this->instructor->id,
            'name'          => 'Kelas N5 Malam B',
            'code'          => 'N5-MLM-02',
            'status'        => 'active',
            'max_students'  => 25,
            'start_date'    => now()->toDateString(),
            'meeting_link'  => 'https://meet.google.com/abc-defg-hij',
            'notes'         => 'Kelas hybrid dengan tatap muka virtual via Meet',
        ]);

        $response->assertRedirect(route('admin.kelas.index'));

        $this->assertDatabaseHas('classes', [
            'name'         => 'Kelas N5 Malam B',
            'code'         => 'N5-MLM-02',
            'status'       => 'active',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
        ]);
    }

    public function test_admin_can_add_and_remove_student_from_class(): void
    {
        $newStudent = User::factory()->create([
            'role'      => 'student',
            'is_active' => true,
        ]);

        $addResponse = $this->actingAs($this->admin)->post(route('admin.kelas.addStudent', $this->classRoom), [
            'student_id' => $newStudent->id,
        ]);

        $addResponse->assertRedirect();

        $this->assertDatabaseHas('class_students', [
            'class_id'   => $this->classRoom->id,
            'student_id' => $newStudent->id,
            'status'     => 'active',
        ]);

        $removeResponse = $this->actingAs($this->admin)->delete(route('admin.kelas.removeStudent', [$this->classRoom, $newStudent]));
        $removeResponse->assertRedirect();

        $this->assertDatabaseMissing('class_students', [
            'class_id'   => $this->classRoom->id,
            'student_id' => $newStudent->id,
        ]);
    }

    public function test_admin_can_add_and_remove_class_schedule(): void
    {
        $addResponse = $this->actingAs($this->admin)->post(route('admin.kelas.addSchedule', $this->classRoom), [
            'day_of_week' => 'Senin',
            'start_time'  => '08:30',
            'end_time'    => '11:30',
            'room'        => 'Ruang Sakura (Lt. 2)',
            'notes'       => 'Materi Bunpou N5',
        ]);

        $addResponse->assertRedirect();

        $this->assertDatabaseHas('schedules', [
            'class_id'    => $this->classRoom->id,
            'day_of_week' => 'Senin',
            'room'        => 'Ruang Sakura (Lt. 2)',
        ]);

        $schedule = \App\Models\Schedule::where('class_id', $this->classRoom->id)->first();

        // Verify it shows up in Instructor Jadwal page
        $instructorJadwalResponse = $this->actingAs($this->instructor)->get(route('instructor.jadwal'));
        $instructorJadwalResponse->assertStatus(200);
        $instructorJadwalResponse->assertSee('Ruang Sakura (Lt. 2)');

        $removeResponse = $this->actingAs($this->admin)->delete(route('admin.kelas.removeSchedule', [$this->classRoom, $schedule]));
        $removeResponse->assertRedirect();

        $this->assertDatabaseMissing('schedules', [
            'id' => $schedule->id,
        ]);
    }

    public function test_admin_can_issue_certificate(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.sertifikat.store'), [
            'student_id'         => $this->student->id,
            'certificate_number' => 'CERT/LPK/2026/0001',
            'certificate_name'   => 'Sertifikat Kelulusan Program Bahasa Jepang',
            'class_id'           => $this->classRoom->id,
            'program_id'         => $this->program->id,
            'issue_date'         => now()->toDateString(),
            'final_grade'        => 90.5,
            'grade_letter'       => 'A',
        ]);

        $response->assertRedirect(route('admin.sertifikat.index'));

        $this->assertDatabaseHas('certificates', [
            'certificate_number' => 'CERT/LPK/2026/0001',
            'student_id'         => $this->student->id,
        ]);
    }

    public function test_admin_can_create_assignment(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.tugas.store'), [
            'class_id'              => $this->classRoom->id,
            'subject_id'            => $this->subject->id,
            'title'                 => 'Tugas Percakapan Bab 1',
            'description'           => 'Buat video percakapan salam sapaan',
            'max_score'             => 100,
            'allow_late_submission' => 1,
            'is_published'          => 1,
        ]);

        $response->assertRedirect(route('admin.tugas.index'));

        $this->assertDatabaseHas('assignments', [
            'title'    => 'Tugas Percakapan Bab 1',
            'class_id' => $this->classRoom->id,
        ]);
    }

    public function test_instructor_can_access_dashboard_and_classes(): void
    {
        $activeClass = ClassRoom::create([
            'program_id'    => $this->program->id,
            'instructor_id' => $this->instructor->id,
            'name'          => 'Kelas Aktif Sensei',
            'code'          => 'AKTIF-01',
            'status'        => 'active',
            'start_date'    => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->instructor)->get(route('instructor.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Kelas Aktif Sensei');

        $classResponse = $this->actingAs($this->instructor)->get(route('instructor.kelas.show', $this->classRoom));
        $classResponse->assertStatus(200);
    }

    public function test_instructor_can_manage_lessons(): void
    {
        $response = $this->actingAs($this->instructor)->get(route('instructor.materi.index'));
        $response->assertStatus(200);

        $createResponse = $this->actingAs($this->instructor)->post(route('instructor.materi.store'), [
            'subject_id'       => $this->subject->id,
            'class_id'         => $this->classRoom->id,
            'title'            => 'Pelajaran Partikel Wa dan Ga',
            'description'      => 'Penjelasan perbedaan pemakaian partikel wa dan ga',
            'content'          => 'Partikel WA digunakan sebagai penanda topik, sedangkan GA sebagai subjek fokus.',
            'type'             => 'text',
            'duration_minutes' => 45,
            'is_published'     => 1,
        ]);

        $createResponse->assertRedirect(route('instructor.materi.index'));

        $this->assertDatabaseHas('lessons', [
            'title'      => 'Pelajaran Partikel Wa dan Ga',
            'created_by' => $this->instructor->id,
            'class_id'   => $this->classRoom->id,
        ]);
    }

    public function test_instructor_can_create_exam_with_questions_and_manage_questions(): void
    {
        $question1 = \App\Models\Question::create([
            'question_text' => 'Soal Tes 1: Apa arti Ohayou?',
            'category'      => 'kosakata',
            'jlpt_level'    => 'N5',
            'points'        => 5,
            'is_active'     => true,
            'created_by'    => $this->instructor->id,
        ]);

        $question2 = \App\Models\Question::create([
            'question_text' => 'Soal Tes 2: Apa arti Konnichiwa?',
            'category'      => 'kosakata',
            'jlpt_level'    => 'N5',
            'points'        => 5,
            'is_active'     => true,
            'created_by'    => $this->instructor->id,
        ]);

        // 1. Instructor can render create page and see questions
        $createPageResponse = $this->actingAs($this->instructor)->get(route('instructor.ujian.create'));
        $createPageResponse->assertStatus(200);
        $createPageResponse->assertSee('Soal Tes 1: Apa arti Ohayou?');

        // 2. Instructor can create exam with selected question1
        $storeResponse = $this->actingAs($this->instructor)->post(route('instructor.ujian.store'), [
            'title'            => 'Ujian Tengah Semester N5',
            'type'             => 'ujian_tengah',
            'jlpt_level'       => 'N5',
            'class_id'         => $this->classRoom->id,
            'subject_id'       => $this->subject->id,
            'duration_minutes' => 60,
            'passing_score'    => 70,
            'is_published'     => 1,
            'question_ids'     => [$question1->id],
        ]);

        $storeResponse->assertRedirect();

        $exam = \App\Models\Exam::where('title', 'Ujian Tengah Semester N5')->first();
        $this->assertNotNull($exam);
        $this->assertEquals(1, $exam->questions()->count());

        // 3. Instructor can attach question2 via show page modal
        $addQResponse = $this->actingAs($this->instructor)->post(route('instructor.ujian.addQuestion', $exam), [
            'question_id' => $question2->id,
        ]);
        $addQResponse->assertRedirect();
        $this->assertEquals(2, $exam->fresh()->questions()->count());

        // 4. Instructor can remove question1
        $removeQResponse = $this->actingAs($this->instructor)->delete(route('instructor.ujian.removeQuestion', [$exam, $question1]));
        $removeQResponse->assertRedirect();
        $this->assertEquals(1, $exam->fresh()->questions()->count());
    }

    public function test_instructor_can_download_question_templates(): void
    {
        $csvResponse = $this->actingAs($this->instructor)->get(route('instructor.soal.template', 'csv'));
        $csvResponse->assertStatus(200);
        $csvResponse->assertHeader('Content-Disposition', 'attachment; filename="template_soal_lpk.csv"');

        $docxResponse = $this->actingAs($this->instructor)->get(route('instructor.soal.template', 'docx'));
        $docxResponse->assertStatus(200);
        $docxResponse->assertHeader('Content-Disposition', 'attachment; filename="template_soal_lpk.docx"');

        $txtResponse = $this->actingAs($this->instructor)->get(route('instructor.soal.template', 'txt'));
        $txtResponse->assertStatus(200);
        $txtResponse->assertHeader('Content-Disposition', 'attachment; filename="template_soal_lpk.txt"');
    }

    public function test_instructor_can_import_questions_from_csv_document(): void
    {
        $parser = new \App\Services\QuestionDocumentParserService();
        $csvData = $parser->generateCsvTemplate();

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('soal_n5.csv', $csvData);

        $response = $this->actingAs($this->instructor)->post(route('instructor.soal.import'), [
            'document'   => $file,
            'subject_id' => $this->subject->id,
        ]);

        $response->assertRedirect(route('instructor.soal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('questions', [
            'question_text' => 'Apa arti dari kata 「猫」(ねこ)?',
            'created_by'    => $this->instructor->id,
            'subject_id'    => $this->subject->id,
        ]);
    }

    public function test_instructor_can_import_questions_from_docx_document(): void
    {
        $parser = new \App\Services\QuestionDocumentParserService();
        $docxBinary = $parser->generateDocxTemplate();

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('soal_n5.docx', $docxBinary);

        $response = $this->actingAs($this->instructor)->post(route('instructor.soal.import'), [
            'document' => $file,
        ]);

        $response->assertRedirect(route('instructor.soal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('questions', [
            'question_text' => 'Apa arti dari kata 「猫」(ねこ)?',
            'created_by'    => $this->instructor->id,
        ]);
    }

    public function test_instructor_can_import_questions_directly_into_exam(): void
    {
        $exam = \App\Models\Exam::create([
            'title'            => 'Ujian Kosakata N5',
            'type'             => 'latihan',
            'jlpt_level'       => 'N5',
            'duration_minutes' => 45,
            'passing_score'    => 70,
            'created_by'       => $this->instructor->id,
        ]);

        $parser = new \App\Services\QuestionDocumentParserService();
        $csvData = $parser->generateCsvTemplate();
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('soal_exam.csv', $csvData);

        $response = $this->actingAs($this->instructor)->post(route('instructor.ujian.importQuestions', $exam), [
            'document' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals(3, $exam->fresh()->questions()->count());
    }

    public function test_instructor_can_create_exam_with_document_upload(): void
    {
        $parser = new \App\Services\QuestionDocumentParserService();
        $txtData = $parser->generateTextTemplate();
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('soal_create.txt', $txtData);

        $response = $this->actingAs($this->instructor)->post(route('instructor.ujian.store'), [
            'title'            => 'Ujian Bersama File Dokumen',
            'type'             => 'latihan',
            'jlpt_level'       => 'N5',
            'duration_minutes' => 60,
            'passing_score'    => 70,
            'document'         => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $exam = \App\Models\Exam::where('title', 'Ujian Bersama File Dokumen')->first();
        $this->assertNotNull($exam);
        $this->assertEquals(3, $exam->questions()->count());
    }

    public function test_instructor_can_record_attendance(): void
    {
        $response = $this->actingAs($this->instructor)->post(route('instructor.absensi.store', $this->classRoom), [
            'date'       => now()->toDateString(),
            'attendance' => [
                $this->student->id => 'present',
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('attendance', [
            'class_id'   => $this->classRoom->id,
            'student_id' => $this->student->id,
            'status'     => 'hadir',
        ]);
    }

    public function test_student_can_view_japanese_modules(): void
    {
        $hiraganaResponse = $this->actingAs($this->student)->get(route('student.hiragana-katakana'));
        $hiraganaResponse->assertStatus(200);

        $kanjiResponse = $this->actingAs($this->student)->get(route('student.kanji'));
        $kanjiResponse->assertStatus(200);

        $kosakataResponse = $this->actingAs($this->student)->get(route('student.kosakata.index'));
        $kosakataResponse->assertStatus(200);
    }

    public function test_admin_can_create_and_manage_payments(): void
    {
        // 1. Can view index and create form
        $this->actingAs($this->admin)->get(route('admin.pembayaran.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.pembayaran.create'))->assertStatus(200);

        // 2. Can store payment
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.pembayaran.store'), [
            'student_id'     => $this->student->id,
            'class_id'       => $this->classRoom->id,
            'description'    => 'Biaya Program N5 Intensif',
            'amount'         => 2500000,
            'due_date'       => now()->addWeeks(2)->toDateString(),
            'payment_method' => 'transfer',
            'status'         => 'unpaid',
        ]);

        $storeResponse->assertRedirect(route('admin.pembayaran.index'));
        $storeResponse->assertSessionHas('success');

        $payment = \App\Models\Payment::where('student_id', $this->student->id)
            ->where('description', 'Biaya Program N5 Intensif')
            ->first();

        $this->assertNotNull($payment);
        $this->assertNotEmpty($payment->invoice_number);
        $this->assertStringStartsWith('INV-', $payment->invoice_number);
        $this->assertEquals(2500000, $payment->amount);
        $this->assertEquals('unpaid', $payment->status);

        // 3. Can view detail
        $this->actingAs($this->admin)->get(route('admin.pembayaran.show', $payment))->assertStatus(200);

        // 4. Can update status to paid
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.pembayaran.update', $payment), [
            'status' => 'paid',
            'notes'  => 'Pelunasan transfer via BCA',
        ]);

        $updateResponse->assertRedirect();
        $this->assertEquals('paid', $payment->fresh()->status);
        $this->assertEquals(2500000, $payment->fresh()->amount_paid);
    }

    public function test_storage_link_and_fallback_route_serves_uploaded_files(): void
    {
        // Create a dummy file in storage/app/public/payments/test.jpg
        $testDir = storage_path('app/public/payments');
        if (!file_exists($testDir)) {
            mkdir($testDir, 0755, true);
        }
        $testFile = $testDir . '/test_sample.jpg';
        file_put_contents($testFile, 'fake-image-content');

        // Test GET via storage fallback route
        $this->withoutExceptionHandling();
        try {
            $response = $this->get('/storage/payments/test_sample.jpg');
        } catch (\Throwable $e) {
            dd($e->getMessage(), $e->getTraceAsString());
        }
        $response->assertStatus(200);

        // Clean up
        @unlink($testFile);
    }

    public function test_student_without_program_or_payment_cannot_see_learning_menu(): void
    {
        $newStudent = User::factory()->create([
            'role'      => 'student',
            'is_active' => true,
        ]);

        $this->assertFalse($newStudent->hasEnrolledProgram());
        $this->assertFalse($newStudent->hasPaidProgram());
        $this->assertFalse($newStudent->canAccessLearningFeatures());

        // 1. Dashboard does not show learning menus in sidebar
        $response = $this->actingAs($newStudent)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee(route('student.jadwal'));
        $response->assertDontSee(route('student.materi.index'));
        $response->assertDontSee(route('student.progres'));
        $response->assertDontSee(route('student.ujian.index'));
        $response->assertSee('Akses Pembelajaran Belum Aktif');

        // 2. Direct route access is redirected to dashboard
        $materiResponse = $this->actingAs($newStudent)->get(route('student.materi.index'));
        $materiResponse->assertRedirect(route('student.dashboard'));
        $materiResponse->assertSessionHas('error');
    }

    public function test_student_with_unpaid_payment_cannot_access_learning_features(): void
    {
        $unpaidStudent = User::factory()->create([
            'role'      => 'student',
            'is_active' => true,
        ]);
        $this->classRoom->students()->attach($unpaidStudent->id, [
            'status'    => 'active',
            'joined_at' => now(),
        ]);
        \App\Models\Payment::create([
            'invoice_number' => 'INV-UNPAID-001',
            'student_id'     => $unpaidStudent->id,
            'class_id'       => $this->classRoom->id,
            'description'    => 'Biaya Program Belum Lunas',
            'amount'         => 2000000,
            'amount_paid'    => 0,
            'status'         => 'unpaid',
        ]);

        $this->assertTrue($unpaidStudent->hasEnrolledProgram());
        $this->assertFalse($unpaidStudent->hasPaidProgram());
        $this->assertFalse($unpaidStudent->canAccessLearningFeatures());

        // Sidebar hides learning menu
        $response = $this->actingAs($unpaidStudent)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee(route('student.jadwal'));
        $response->assertDontSee(route('student.materi.index'));
        $response->assertDontSee(route('student.progres'));
        $response->assertSee('Tagihan Menunggu Pembayaran:');

        // Direct route access is blocked
        $jadwalResponse = $this->actingAs($unpaidStudent)->get(route('student.jadwal'));
        $jadwalResponse->assertRedirect(route('student.dashboard'));
        $jadwalResponse->assertSessionHas('error');
    }

    public function test_student_with_active_class_and_paid_payment_can_access_learning_features(): void
    {
        $this->assertTrue($this->student->hasEnrolledProgram());
        $this->assertTrue($this->student->hasPaidProgram());
        $this->assertTrue($this->student->canAccessLearningFeatures());

        $response = $this->actingAs($this->student)->get(route('student.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Jadwal Belajar');
        $response->assertSee('Materi');
        $response->assertSee('Progres');
        $response->assertSee('Belajar Sekarang');

        // Direct access is allowed
        $this->actingAs($this->student)->get(route('student.materi.index'))->assertStatus(200);
        $this->actingAs($this->student)->get(route('student.jadwal'))->assertStatus(200);
        $this->actingAs($this->student)->get(route('student.progres'))->assertStatus(200);
    }

    public function test_online_enrollment_creates_enrollment_and_payment_bill(): void
    {
        $response = $this->post(route('enrollment.store'), [
            'full_name'           => 'Budi Santoso',
            'email'               => 'budi.santoso@example.com',
            'phone'               => '081234567890',
            'birth_date'          => '2000-05-15',
            'gender'              => 'L',
            'education_level'     => 'SMA/SMK',
            'program_id'          => $this->program->id,
            'class_id'            => $this->classRoom->id,
            'japanese_experience' => 'Belum pernah belajar',
            'schedule_preference' => 'Pagi (07.00-12.00)',
            'notes'               => 'Saya ingin belajar intensif.',
        ]);

        $enrollment = \App\Models\Enrollment::where('email', 'budi.santoso@example.com')->first();
        $this->assertNotNull($enrollment);
        $this->assertEquals($this->program->id, $enrollment->program_id);
        $this->assertEquals($this->classRoom->id, $enrollment->class_id);

        $response->assertRedirect(route('enrollment.success', $enrollment->registration_number));

        // User account created with is_active = false (waiting admin verification)
        $user = \App\Models\User::where('email', 'budi.santoso@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('student', $user->role);
        $this->assertFalse($user->is_active); // Must NOT be active before admin verification
        $this->assertEquals($user->id, $enrollment->user_id);
        $this->assertGuest(); // Must NOT auto login

        // Payment invoice created corresponding to class & program price
        $payment = \App\Models\Payment::where('enrollment_id', $enrollment->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals($this->classRoom->id, $payment->class_id);
        $this->assertEquals($this->program->price, $payment->amount);
        $this->assertEquals('unpaid', $payment->status);
        $this->assertStringStartsWith('INV-', $payment->invoice_number);

        // Success page renders registration details and payment invoice without credentials
        $successResponse = $this->get(route('enrollment.success', $enrollment->registration_number));
        $successResponse->assertStatus(200);
        $successResponse->assertSee($enrollment->registration_number);
        $successResponse->assertSee($payment->invoice_number);
        $successResponse->assertSee('Tagihan Pembayaran');
        $successResponse->assertSee('Menunggu Verifikasi Admin');
        $successResponse->assertDontSee('Akun Siswa Baru Telah Dibuat');
        $successResponse->assertSee(number_format($payment->amount, 0, ',', '.'));
        $successResponse->assertSee('Bukti Transfer / Pembayaran');

        // Calon siswa uploads payment proof directly from success page
        \Illuminate\Support\Facades\Storage::fake('public');
        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('bukti_transfer.jpg', 150, 'image/jpeg');

        $uploadResponse = $this->post(route('enrollment.uploadProof', $enrollment->registration_number), [
            'payment_proof'  => $fakeFile,
            'payment_method' => 'transfer',
            'sender_name'    => 'Budi Santoso',
            'notes'          => 'Transfer via BCA',
        ]);

        $uploadResponse->assertRedirect(route('enrollment.success', $enrollment->registration_number));
        $uploadResponse->assertSessionHas('success');

        $payment->refresh();
        $this->assertNotNull($payment->payment_proof);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($payment->payment_proof);

        // Success page shows uploaded proof
        $updatedSuccess = $this->get(route('enrollment.success', $enrollment->registration_number));
        $updatedSuccess->assertSee('Bukti Pembayaran Terlampir');
        $updatedSuccess->assertSee('Sudah Diunggah');

        // Admin verifies & accepts enrollment -> activates user account
        $acceptResponse = $this->actingAs($this->admin)->patch(route('admin.pendaftaran.accept', $enrollment));
        $acceptResponse->assertRedirect();
        $this->assertTrue($user->fresh()->is_active); // Account is now active after verification!
    }

    public function test_initial_admin_migration_creates_admin_from_env(): void
    {
        $migration = require database_path('migrations/2026_12_03_000000_create_initial_admin_user.php');

        // Without env variables, migration should return without failing or inserting
        putenv('ADMIN_EMAIL');
        putenv('ADMIN_PASSWORD');
        unset($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_PASSWORD'], $_SERVER['ADMIN_EMAIL'], $_SERVER['ADMIN_PASSWORD']);
        $countBefore = User::count();
        $migration->up();
        $this->assertEquals($countBefore, User::count());

        // With env variables set, migration creates an active admin user
        putenv('ADMIN_EMAIL=deploy-admin@nihongo-lc.id');
        putenv('ADMIN_PASSWORD=SuperSecret123!');
        putenv('ADMIN_NAME=Deploy Admin');
        $_ENV['ADMIN_EMAIL'] = 'deploy-admin@nihongo-lc.id';
        $_ENV['ADMIN_PASSWORD'] = 'SuperSecret123!';
        $_ENV['ADMIN_NAME'] = 'Deploy Admin';

        try {
            $migration->up();

            $created = User::where('email', 'deploy-admin@nihongo-lc.id')->first();
            $this->assertNotNull($created);
            $this->assertEquals('Deploy Admin', $created->name);
            $this->assertEquals('admin', $created->role);
            $this->assertTrue((bool) $created->is_active);
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SuperSecret123!', $created->password));

            // Idempotent: calling up() again does not duplicate or throw
            $migration->up();
            $this->assertEquals(1, User::where('email', 'deploy-admin@nihongo-lc.id')->count());
        } finally {
            putenv('ADMIN_EMAIL');
            putenv('ADMIN_PASSWORD');
            putenv('ADMIN_NAME');
            unset($_ENV['ADMIN_EMAIL'], $_ENV['ADMIN_PASSWORD'], $_ENV['ADMIN_NAME']);
        }
    }

    public function test_storage_fallback_blocks_directory_traversal(): void
    {
        $this->get('/storage/../../.env')->assertStatus(404);
    }

    public function test_student_sees_multiple_lessons_embed_urls_and_attachment_download(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $storedPath = \Illuminate\Http\UploadedFile::fake()
            ->create('modul-bab-2.pdf', 32, 'application/pdf')
            ->store('lessons', 'public');

        $lesson1 = \App\Models\Lesson::create([
            'subject_id' => $this->subject->id,
            'class_id' => $this->classRoom->id,
            'created_by' => $this->instructor->id,
            'title' => 'bab 1',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ?si=share123',
            'type' => 'video',
            'is_published' => true,
        ]);

        $lesson2 = \App\Models\Lesson::create([
            'subject_id' => $this->subject->id,
            'class_id' => $this->classRoom->id,
            'created_by' => $this->instructor->id,
            'title' => 'bab 2',
            'video_url' => 'https://www.youtube.com/watch?v=9bZkp7q19f0&t=15',
            'file_attachment' => $storedPath,
            'type' => 'mixed',
            'is_published' => true,
        ]);

        $otherClass = ClassRoom::create([
            'program_id' => $this->program->id,
            'instructor_id' => $this->instructor->id,
            'name' => 'Batch 1',
            'code' => 'BATCH-OTHER',
            'status' => 'active',
        ]);

        $blockedLesson = \App\Models\Lesson::create([
            'subject_id' => $this->subject->id,
            'class_id' => $otherClass->id,
            'created_by' => $this->instructor->id,
            'title' => 'bab khusus kelas lain',
            'file_attachment' => $storedPath,
            'type' => 'text',
            'is_published' => true,
        ]);

        $this->assertSame('https://www.youtube.com/embed/dQw4w9WgXcQ?rel=0', $lesson1->embed_video_url);
        $this->assertSame('https://www.youtube.com/embed/9bZkp7q19f0?rel=0', $lesson2->embed_video_url);

        $indexResponse = $this->actingAs($this->student)->get(route('student.materi.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('bab 1');
        $indexResponse->assertSee('bab 2');
        $indexResponse->assertDontSee('bab khusus kelas lain');

        $showResponse = $this->actingAs($this->student)->get(route('student.materi.show', $lesson2));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('https://www.youtube.com/embed/9bZkp7q19f0?rel=0', false);
        $showResponse->assertSee('referrerpolicy="strict-origin-when-cross-origin"', false);
        $showResponse->assertSee(route('student.materi.download', $lesson2), false);

        $inlineAttachment = $this->actingAs($this->student)->get(route('student.materi.download', $lesson2));
        $inlineAttachment->assertStatus(200);

        $downloadAttachment = $this->actingAs($this->student)->get(route('student.materi.download', ['lesson' => $lesson2, 'download' => 1]));
        $downloadAttachment->assertStatus(200);

        $this->actingAs($this->student)->get(route('student.materi.download', $blockedLesson))->assertStatus(403);
        $this->actingAs($this->instructor)->get(route('instructor.materi.download', $lesson2))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.materi.download', $lesson2))->assertStatus(200);
    }

    public function test_instructor_and_admin_can_view_assignment_submissions_and_grade(): void
    {
        $assignment = Assignment::create([
            'class_id' => $this->classRoom->id,
            'subject_id' => $this->subject->id,
            'created_by' => $this->instructor->id,
            'title' => 'Tugas Hiragana Bab 1',
            'max_score' => 100,
            'is_published' => true,
        ]);

        $submission = \App\Models\Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $this->student->id,
            'answer_text' => 'Sudah selesai dikerjakan.',
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);

        $this->actingAs($this->instructor)
            ->get(route('instructor.tugas.submissions', $assignment))
            ->assertStatus(200)
            ->assertSee('Tugas Hiragana Bab 1');

        $this->actingAs($this->instructor)
            ->post(route('instructor.tugas.grade', [$assignment, $submission]), [
                'score' => 92,
                'feedback' => 'Bagus sekali',
            ])
            ->assertRedirect();

        $this->assertEquals(92, (float) $submission->fresh()->score);

        $this->actingAs($this->admin)
            ->post(route('admin.tugas.gradeSubmission', [$assignment, $submission]), [
                'score' => 95,
                'feedback' => 'Revisi nilai admin',
            ])
            ->assertRedirect();

        $this->assertEquals(95, (float) $submission->fresh()->score);
    }

    public function test_public_seo_sitemap_robots_and_structured_data(): void
    {
        $sitemap = $this->get(route('sitemap'));
        $sitemap->assertStatus(200);
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('<urlset', false);
        $sitemap->assertSee(route('program.show', $this->program->slug), false);
        $sitemap->assertSee(route('artikel.show', 'panduan-belajar-hiragana'), false);

        $home = $this->get(route('home'));
        $home->assertStatus(200);
        $home->assertSee('<link rel="canonical"', false);
        $home->assertSee('property="og:title"', false);
        $home->assertSee('EducationalOrganization', false);

        $faq = $this->get(route('faq'));
        $faq->assertStatus(200);
        $faq->assertSee('FAQPage', false);

        $this->get('/artikel/slug-tidak-ada')->assertStatus(404);
    }

    public function test_mobile_responsive_drawer_classes_and_idle_session_timeout(): void
    {
        $instructorDash = $this->actingAs($this->instructor)->get(route('instructor.dashboard'));
        $instructorDash->assertStatus(200);
        $instructorDash->assertSee('sidebarOpen: false', false);
        $instructorDash->assertSee('Buka menu navigasi', false);
        $instructorDash->assertSee('nlc-idle-toast', false);

        $adminDash = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $adminDash->assertStatus(200);
        $adminDash->assertSee('sidebarOpen: false', false);
        $adminDash->assertSee('Buka menu navigasi', false);
        $adminDash->assertSee('nlc-idle-toast', false);

        config(['session.idle_timeout' => 15]);
        $this->actingAs($this->student)
            ->withSession(['last_activity_at' => time() - (16 * 60)])
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }

    public function test_new_google_user_must_complete_enrollment_form_before_student_dashboard(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $abstractUser = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-uid-999');
        $abstractUser->shouldReceive('getEmail')->andReturn('google.baru@example.com');
        $abstractUser->shouldReceive('getName')->andReturn('Siswa Google Baru');
        $abstractUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/avatar.jpg');

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver->user')->andReturn($abstractUser);

        $callbackResponse = $this->get(route('auth.google.callback'));
        $callbackResponse->assertRedirect(route('enrollment.create'));

        $googleUser = User::where('email', 'google.baru@example.com')->first();
        $this->assertNotNull($googleUser);
        $this->assertSame('google-uid-999', $googleUser->google_id);
        $this->assertTrue($googleUser->requires_enrollment);
        $this->assertTrue($googleUser->needsEnrollmentOnboarding());
        $this->assertAuthenticatedAs($googleUser);

        // Attempt to visit student dashboard before filling enrollment -> redirected back to /daftar
        $this->actingAs($googleUser)->get(route('student.dashboard'))->assertRedirect(route('enrollment.create'));
        $this->actingAs($googleUser)->get(route('dashboard'))->assertRedirect(route('enrollment.create'));

        // Enrollment page prefills Google user's name and email
        $this->actingAs($googleUser)->get(route('enrollment.create'))
            ->assertStatus(200)
            ->assertSee('Siswa Google Baru')
            ->assertSee('google.baru@example.com');

        // Submit enrollment form -> onboarding complete
        $submitResponse = $this->actingAs($googleUser)->post(route('enrollment.store'), [
            'full_name' => 'Siswa Google Baru',
            'email' => 'google.baru@example.com',
            'phone' => '081299988877',
            'program_id' => $this->program->id,
            'class_id' => $this->classRoom->id,
        ]);

        $enrollment = \App\Models\Enrollment::where('user_id', $googleUser->id)->first();
        $this->assertNotNull($enrollment);
        $submitResponse->assertRedirect(route('enrollment.success', $enrollment->registration_number));

        $googleUser->refresh();
        $this->assertFalse($googleUser->requires_enrollment);
        $this->assertFalse($googleUser->needsEnrollmentOnboarding());

        // Student dashboard is now reachable
        $this->actingAs($googleUser)->get(route('student.dashboard'))->assertStatus(200);
    }

    public function test_existing_google_user_logs_in_directly_to_dashboard(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $abstractUser = \Mockery::mock(\Laravel\Socialite\Two\User::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-existing-1');
        $abstractUser->shouldReceive('getEmail')->andReturn($this->student->email);
        $abstractUser->shouldReceive('getName')->andReturn($this->student->name);
        $abstractUser->shouldReceive('getAvatar')->andReturn(null);

        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver->user')->andReturn($abstractUser);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->student);
        $this->assertSame('google-existing-1', $this->student->fresh()->google_id);
    }

    public function test_admin_can_delete_enrollment_record_and_inactive_orphan_user(): void
    {
        $inactiveUser = User::factory()->create([
            'role'      => 'student',
            'is_active' => false,
        ]);

        $enrollmentInactive = \App\Models\Enrollment::create([
            'registration_number' => 'REG-TEST-001',
            'user_id'             => $inactiveUser->id,
            'program_id'          => $this->program->id,
            'class_id'            => $this->classRoom->id,
            'full_name'           => $inactiveUser->name,
            'email'               => $inactiveUser->email,
            'phone'               => '081234567890',
            'status'              => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.pendaftaran.destroy', $enrollmentInactive))
            ->assertRedirect(route('admin.pendaftaran.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('enrollments', ['id' => $enrollmentInactive->id]);
        $this->assertDatabaseMissing('users', ['id' => $inactiveUser->id]);

        $enrollmentActive = \App\Models\Enrollment::create([
            'registration_number' => 'REG-TEST-002',
            'user_id'             => $this->student->id,
            'program_id'          => $this->program->id,
            'class_id'            => $this->classRoom->id,
            'full_name'           => $this->student->name,
            'email'               => $this->student->email,
            'phone'               => '081234567891',
            'status'              => 'accepted',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.pendaftaran.destroy', $enrollmentActive))
            ->assertRedirect(route('admin.pendaftaran.index'));

        $this->assertDatabaseMissing('enrollments', ['id' => $enrollmentActive->id]);
        $this->assertDatabaseHas('users', ['id' => $this->student->id]);
    }

    public function test_admin_and_instructor_can_edit_kanji_kana_kotoba_and_student_flashcards_work(): void
    {
        // Admin creates and updates Kanji
        $this->actingAs($this->admin)->post(route('admin.kanji.store'), [
            'character'   => '語',
            'onyomi'      => 'ゴ',
            'kunyomi'     => 'かた.る',
            'meaning'     => 'Bahasa, Kata',
            'jlpt_level'  => 'N5',
            'strokes'     => 14,
            'is_active'   => 1,
        ])->assertRedirect(route('admin.kanji.index'));

        $kanji = \App\Models\Kanji::where('character', '語')->firstOrFail();

        $this->actingAs($this->instructor)->put(route('instructor.kanji.update', $kanji), [
            'character'   => '語',
            'onyomi'      => 'ゴ',
            'kunyomi'     => 'かた.る',
            'meaning'     => 'Bahasa Jepang (Diedit Pengajar)',
            'jlpt_level'  => 'N5',
            'strokes'     => 14,
            'is_active'   => 1,
        ])->assertRedirect(route('instructor.kanji.index'));

        // Admin creates & Instructor edits Kana
        $this->actingAs($this->admin)->post(route('admin.kana.store'), [
            'script'    => 'hiragana',
            'character' => 'ゐ',
            'romaji'    => 'wi',
            'row_group' => 'Tambahan',
            'is_active' => 1,
        ])->assertRedirect(route('admin.kana.index'));

        $kana = \App\Models\Kana::where('character', 'ゐ')->firstOrFail();

        $this->actingAs($this->instructor)->put(route('instructor.kana.update', $kana), [
            'script'    => 'hiragana',
            'character' => 'ゐ',
            'romaji'    => 'wi-edit',
            'row_group' => 'Tambahan',
            'is_active' => 1,
        ])->assertRedirect(route('instructor.kana.index'));

        // Instructor creates & Admin edits Kotoba
        $this->actingAs($this->instructor)->post(route('instructor.kotoba.store'), [
            'japanese'    => '先生',
            'hiragana'    => 'せんせい',
            'romaji'      => 'sensei',
            'meaning_id'  => 'Guru / Pengajar',
            'jlpt_level'  => 'N5',
        ])->assertRedirect(route('instructor.kotoba.index'));

        $kotoba = \App\Models\Vocabulary::where('japanese', '先生')->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.kosakata.update', $kotoba), [
            'japanese'    => '先生',
            'hiragana'    => 'せんせい',
            'romaji'      => 'sensei',
            'meaning_id'  => 'Sensei / Pengajar LPK',
            'jlpt_level'  => 'N5',
        ])->assertRedirect(route('admin.kosakata.index'));

        // Student views updated pages + flashcards
        $this->actingAs($this->student)->get(route('student.kanji'))
            ->assertStatus(200)
            ->assertSee('Bahasa Jepang (Diedit Pengajar)');

        $this->actingAs($this->student)->get(route('student.kanji.flashcard'))
            ->assertStatus(200)
            ->assertSee('Mode Flashcard')
            ->assertSee("tab: 'flashcard'", false);

        $this->actingAs($this->student)->get(route('student.hiragana-katakana'))
            ->assertStatus(200)
            ->assertSee('wi-edit');

        $this->actingAs($this->student)->get(route('student.hiragana-katakana.flashcard'))
            ->assertStatus(200)
            ->assertSee('Mode Flashcard')
            ->assertSee("tab: 'flashcard'", false);

        $this->actingAs($this->student)->get(route('student.kosakata.index'))
            ->assertStatus(200)
            ->assertSee('Kotoba')
            ->assertSee('Sensei / Pengajar LPK');
    }

    public function test_lesson_and_assignment_locking_unlocks_only_after_passing_grade(): void
    {
        $lesson1 = \App\Models\Lesson::create([
            'subject_id'    => $this->subject->id,
            'class_id'      => $this->classRoom->id,
            'created_by'    => $this->instructor->id,
            'title'         => 'Bab 1: Salam Pembuka',
            'sort_order'    => 1,
            'passing_grade' => 75,
            'is_locked'     => false,
            'type'          => 'text',
            'is_published'  => true,
        ]);

        $lesson2 = \App\Models\Lesson::create([
            'subject_id'    => $this->subject->id,
            'class_id'      => $this->classRoom->id,
            'created_by'    => $this->instructor->id,
            'title'         => 'Bab 2: Perkenalan Lanjut',
            'sort_order'    => 2,
            'passing_grade' => 80,
            'is_locked'     => true,
            'type'          => 'text',
            'is_published'  => true,
        ]);

        $task1 = Assignment::create([
            'class_id'      => $this->classRoom->id,
            'subject_id'    => $this->subject->id,
            'lesson_id'     => $lesson1->id,
            'created_by'    => $this->instructor->id,
            'title'         => 'Evaluasi Bab 1',
            'max_score'     => 100,
            'passing_grade' => 75,
            'is_published'  => true,
        ]);

        $task2 = Assignment::create([
            'class_id'      => $this->classRoom->id,
            'subject_id'    => $this->subject->id,
            'lesson_id'     => $lesson2->id,
            'created_by'    => $this->instructor->id,
            'title'         => 'Evaluasi Bab 2',
            'max_score'     => 100,
            'passing_grade' => 80,
            'is_published'  => true,
        ]);

        // Initially Lesson 1 open, Lesson 2 and Task 2 locked
        $this->actingAs($this->student)->get(route('student.materi.index'))
            ->assertStatus(200)
            ->assertSee('Bab 1: Salam Pembuka')
            ->assertSee('Bab 2: Perkenalan Lanjut')
            ->assertSee('Terkunci');

        $this->actingAs($this->student)->get(route('student.materi.show', $lesson1))
            ->assertStatus(200)
            ->assertSee('Evaluasi Bab 1');

        $this->actingAs($this->student)->get(route('student.materi.show', $lesson2))
            ->assertRedirect(route('student.materi.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->student)->get(route('student.tugas.show', $task2))
            ->assertRedirect(route('student.materi.index'))
            ->assertSessionHas('error');

        // Student submits task1 from lesson1
        $this->actingAs($this->student)->post(route('student.tugas.submit', $task1), [
            'answer_text' => 'Ohayou gozaimasu',
            'from_lesson' => 1,
        ])->assertRedirect(route('student.materi.show', $lesson1));

        $submission = \App\Models\Submission::where('assignment_id', $task1->id)
            ->where('student_id', $this->student->id)
            ->firstOrFail();

        // Grade below passing grade (60 < 75) -> Lesson 2 remains locked
        $this->actingAs($this->instructor)->post(route('instructor.tugas.grade', [$task1, $submission]), [
            'score'    => 60,
            'feedback' => 'Perlu perbaikan',
        ])->assertRedirect();

        $this->actingAs($this->student)->get(route('student.materi.show', $lesson2))
            ->assertRedirect(route('student.materi.index'));

        // Grade meets passing grade (80 >= 75) -> Lesson 2 & Task 2 unlock
        $this->actingAs($this->instructor)->post(route('instructor.tugas.grade', [$task1, $submission]), [
            'score'    => 80,
            'feedback' => 'Bagus, lulus passing grade',
        ])->assertRedirect();

        $this->actingAs($this->student)->get(route('student.materi.show', $lesson2))
            ->assertStatus(200)
            ->assertSee('Bab 2: Perkenalan Lanjut');

        $this->actingAs($this->student)->get(route('student.tugas.show', $task2))
            ->assertStatus(200)
            ->assertSee('Evaluasi Bab 2');
    }

    public function test_two_part_assignment_part1_mc_unlocks_part2_photo_and_recording(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        // Instructor creates assignment with Part 1 MC questions & Part 2 instruction
        $this->actingAs($this->instructor)->post(route('instructor.tugas.store'), [
            'class_id'            => $this->classRoom->id,
            'subject_id'          => $this->subject->id,
            'title'               => 'Tugas 2 Part Hiragana',
            'description'         => 'Kerjakan pilihan ganda lalu unggah foto dan rekaman.',
            'part2_instruction'   => 'Foto tulisan hiragana dan rekam suara membaca.',
            'max_score'           => 100,
            'passing_grade'       => 75,
            'part1_passing_grade' => 75,
            'is_locked'           => 0,
            'is_published'        => 1,
            'questions'           => [
                [
                    'question_text'  => 'Huruf hiragana untuk "a" adalah?',
                    'option_a'       => 'あ',
                    'option_b'       => 'い',
                    'option_c'       => 'う',
                    'option_d'       => 'え',
                    'correct_option' => 'A',
                ],
                [
                    'question_text'  => 'Huruf hiragana untuk "ka" adalah?',
                    'option_a'       => 'さ',
                    'option_b'       => 'か',
                    'option_c'       => 'た',
                    'option_d'       => 'な',
                    'correct_option' => 'B',
                ],
            ],
        ])->assertRedirect(route('instructor.tugas.index'));

        $assignment = Assignment::where('title', 'Tugas 2 Part Hiragana')->with('questions')->firstOrFail();
        $this->assertCount(2, $assignment->questions);
        $q1 = $assignment->questions[0];
        $q2 = $assignment->questions[1];

        // Initially Part 2 is locked for student
        $this->actingAs($this->student)->get(route('student.tugas.show', $assignment))
            ->assertStatus(200)
            ->assertSee('Part 1: Pilihan Ganda')
            ->assertSee('Part 2 Masih Terkunci');

        // Attempting Part 2 submission directly before passing Part 1 is blocked
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $photo = \Illuminate\Http\UploadedFile::fake()->createWithContent('catatan.png', $pngBytes);
        $recording = \Illuminate\Http\UploadedFile::fake()->create('bacaan.mp3', 64, 'audio/mpeg');

        $this->actingAs($this->student)->post(route('student.tugas.submit', $assignment), [
            'part'            => 'part2',
            'part2_photo'     => $photo,
            'part2_recording' => $recording,
        ])->assertRedirect()->assertSessionHas('error');

        // Submit Part 1 with 1/2 wrong (50 < 75) -> still locked
        $this->actingAs($this->student)->post(route('student.tugas.submit', $assignment), [
            'part'    => 'part1',
            'answers' => [
                $q1->id => 'A',
                $q2->id => 'D',
            ],
        ])->assertRedirect(route('student.tugas.show', $assignment))
          ->assertSessionHas('error');

        $sub = \App\Models\Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $this->student->id)
            ->firstOrFail();
        $this->assertFalse($sub->part1_passed);
        $this->assertEquals(50, (float) $sub->part1_score);

        // Retry Part 1 with 2/2 correct (100 >= 75) -> unlocks Part 2
        $this->actingAs($this->student)->post(route('student.tugas.submit', $assignment), [
            'part'    => 'part1',
            'answers' => [
                $q1->id => 'A',
                $q2->id => 'B',
            ],
        ])->assertRedirect(route('student.tugas.show', $assignment))
          ->assertSessionHas('success');

        $this->assertTrue($sub->fresh()->part1_passed);

        $this->actingAs($this->student)->get(route('student.tugas.show', $assignment))
            ->assertStatus(200)
            ->assertSee('Upload Foto Progres Offline')
            ->assertDontSee('Part 2 Masih Terkunci');

        // Now upload Part 2 photo + recording + notes
        $this->actingAs($this->student)->post(route('student.tugas.submit', $assignment), [
            'part'            => 'part2',
            'part2_photo'     => $photo,
            'part2_recording' => $recording,
            'part2_notes'     => 'Sudah latihan menulis 3 halaman di buku.',
        ])->assertRedirect(route('student.tugas.show', $assignment))
          ->assertSessionHas('success');

        $sub->refresh();
        $this->assertNotNull($sub->part2_photo);
        $this->assertNotNull($sub->part2_recording);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($sub->part2_photo);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($sub->part2_recording);

        // Student can preview own Part 2 media inline
        $this->actingAs($this->student)->get(route('student.tugas.submissionMedia', [$assignment, 'photo']))->assertStatus(200);
        $this->actingAs($this->student)->get(route('student.tugas.submissionMedia', [$assignment, 'recording']))->assertStatus(200);

        // Instructor can inspect both Part 1 MC score & Part 2 photo/recording inline
        $this->actingAs($this->instructor)->get(route('instructor.tugas.submissions', $assignment))
            ->assertStatus(200)
            ->assertSee('Part 1 PG')
            ->assertSee('Part 2 Foto Offline')
            ->assertSee('Part 2 Rekaman Offline');
    }

    public function test_student_materials_and_assignments_are_display_only_and_not_downloadable(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $lessonPath = \Illuminate\Http\UploadedFile::fake()
            ->create('materi-rahasia.pdf', 32, 'application/pdf')
            ->store('lessons', 'public');
        $taskPath = \Illuminate\Http\UploadedFile::fake()
            ->create('soal-tugas.txt', 4, 'text/plain')
            ->store('assignments', 'public');
        file_put_contents(\Illuminate\Support\Facades\Storage::disk('public')->path($taskPath), "Soal latihan membaca Bab 1\nContoh kalimat: Ohayou");

        $lesson = \App\Models\Lesson::create([
            'subject_id'      => $this->subject->id,
            'class_id'        => $this->classRoom->id,
            'created_by'      => $this->instructor->id,
            'title'           => 'Materi Terproteksi',
            'file_attachment' => $lessonPath,
            'type'            => 'text',
            'is_published'    => true,
        ]);

        $assignment = Assignment::create([
            'class_id'        => $this->classRoom->id,
            'subject_id'      => $this->subject->id,
            'lesson_id'       => $lesson->id,
            'created_by'      => $this->instructor->id,
            'title'           => 'Tugas Terproteksi',
            'file_attachment' => $taskPath,
            'max_score'       => 100,
            'is_published'    => true,
        ]);

        // Lesson show renders display-only viewer without download links
        $lessonView = $this->actingAs($this->student)->get(route('student.materi.show', $lesson));
        $lessonView->assertStatus(200);
        $lessonView->assertSee('Mode Tampilan Kelas (Display Only)');
        $lessonView->assertDontSee('Unduh');

        // Student attachment endpoint forces inline Content-Disposition even if download=1 is requested
        $fileRes = $this->actingAs($this->student)->get(route('student.materi.download', ['lesson' => $lesson, 'download' => 1]));
        $fileRes->assertStatus(200);
        $disposition = (string) $fileRes->headers->get('Content-Disposition');
        $this->assertStringStartsWith('inline', $disposition);

        // Assignment show displays extracted text inline without "Unduh Soal" button
        $taskView = $this->actingAs($this->student)->get(route('student.tugas.show', $assignment));
        $taskView->assertStatus(200);
        $taskView->assertSee('Mode Tampilan Kelas (Display Only)');
        $taskView->assertSee('Soal latihan membaca Bab 1');
        $taskView->assertDontSee('Unduh Soal');

        $taskFileRes = $this->actingAs($this->student)->get(route('student.tugas.display', $assignment));
        $taskFileRes->assertStatus(200);
        $this->assertStringStartsWith('inline', (string) $taskFileRes->headers->get('Content-Disposition'));

        // Guest/outsider cannot fetch lesson or assignment files directly via /storage/
        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/storage/' . $lessonPath)->assertStatus(403);
        $this->get('/storage/' . $taskPath)->assertStatus(403);
    }

    public function test_admin_and_instructor_can_add_meeting_link_on_lessons_and_student_can_join(): void
    {
        $meetUrl = 'https://meet.google.com/abc-defg-hij';

        $this->actingAs($this->instructor)->post(route('instructor.materi.store'), [
            'subject_id'   => $this->subject->id,
            'class_id'     => $this->classRoom->id,
            'title'        => 'Bab Kaiwa Live',
            'type'         => 'video',
            'meeting_link' => $meetUrl,
            'is_published' => 1,
        ])->assertRedirect(route('instructor.materi.index'));

        $lesson = \App\Models\Lesson::where('title', 'Bab Kaiwa Live')->firstOrFail();
        $this->assertSame($meetUrl, $lesson->meeting_link);

        $updatedMeetUrl = 'https://meet.google.com/xyz-uvwx-rst';
        $this->actingAs($this->admin)->put(route('admin.materi.update', $lesson), [
            'subject_id'   => $this->subject->id,
            'class_id'     => $this->classRoom->id,
            'title'        => 'Bab Kaiwa Live',
            'type'         => 'video',
            'meeting_link' => $updatedMeetUrl,
            'is_published' => 1,
        ])->assertRedirect(route('admin.materi.index'));

        $this->actingAs($this->student)->get(route('student.materi.index'))
            ->assertStatus(200)
            ->assertSee('Ada Link Meet');

        $this->actingAs($this->student)->get(route('student.materi.show', $lesson))
            ->assertStatus(200)
            ->assertSee('Gabung Link Meet')
            ->assertSee($updatedMeetUrl, false);
    }

    public function test_admin_can_attach_existing_lessons_to_class_and_filter_lessons_by_uploader(): void
    {
        $otherClass = ClassRoom::create([
            'program_id'    => $this->program->id,
            'instructor_id' => $this->instructor->id,
            'name'          => 'Kelas Batch Lama',
            'code'          => 'CLS-OLD',
            'status'        => 'active',
        ]);

        $instructorLesson = \App\Models\Lesson::create([
            'subject_id'   => $this->subject->id,
            'class_id'     => $otherClass->id,
            'created_by'   => $this->instructor->id,
            'title'        => 'Materi Pengajar Dari Kelas Lain',
            'type'         => 'text',
            'is_published' => true,
        ]);

        $adminLesson = \App\Models\Lesson::create([
            'subject_id'   => $this->subject->id,
            'class_id'     => $this->classRoom->id,
            'created_by'   => $this->admin->id,
            'title'        => 'Materi Resmi Dari Admin',
            'type'         => 'text',
            'is_published' => true,
        ]);

        // 1. Admin filters /admin/materi by uploader (created_by)
        $this->actingAs($this->admin)->get(route('admin.materi.index', ['created_by' => $this->instructor->id]))
            ->assertStatus(200)
            ->assertSee('Materi Pengajar Dari Kelas Lain')
            ->assertSee($this->instructor->name)
            ->assertDontSee('Materi Resmi Dari Admin');

        $this->actingAs($this->admin)->get(route('admin.materi.index', ['created_by' => $this->admin->id]))
            ->assertStatus(200)
            ->assertSee('Materi Resmi Dari Admin')
            ->assertDontSee('Materi Pengajar Dari Kelas Lain');

        // 2. Before attaching to student's class, student cannot access other class's lesson
        $this->actingAs($this->student)->get(route('student.materi.show', $instructorLesson))
            ->assertStatus(403);

        // 3. Admin views /admin/kelas/{id} and attaches existing lesson from dropdown/modal
        $this->actingAs($this->admin)->get(route('admin.kelas.show', $this->classRoom))
            ->assertStatus(200)
            ->assertSee('Materi Pembelajaran Kelas')
            ->assertSee('Materi Pengajar Dari Kelas Lain');

        $this->actingAs($this->admin)->post(route('admin.kelas.addLesson', $this->classRoom), [
            'lesson_ids' => [$instructorLesson->id],
        ])->assertRedirect();

        // Now student in this class sees and can access the attached lesson
        $this->actingAs($this->student)->get(route('student.materi.index'))
            ->assertStatus(200)
            ->assertSee('Materi Pengajar Dari Kelas Lain');

        $this->actingAs($this->student)->get(route('student.materi.show', $instructorLesson))
            ->assertStatus(200)
            ->assertSee('Materi Pengajar Dari Kelas Lain');

        // 4. Detach from class removes student's access without deleting master lesson
        $this->actingAs($this->admin)->delete(route('admin.kelas.removeLesson', [$this->classRoom, $instructorLesson]))
            ->assertRedirect();

        $this->assertDatabaseHas('lessons', ['id' => $instructorLesson->id]);
        $this->actingAs($this->student)->get(route('student.materi.show', $instructorLesson))
            ->assertStatus(403);
    }
}
