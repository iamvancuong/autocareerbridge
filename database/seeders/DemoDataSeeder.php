<?php

namespace Database\Seeders;

use App\Models\AcademicAffair;
use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Company;
use App\Models\Hiring;
use App\Models\Job;
use App\Models\Major;
use App\Models\Notification;
use App\Models\Resume;
use App\Models\Skill;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dữ liệu trình diễn cho hệ thống Auto Career Bridge.
 *
 * ⚠️ TOÀN BỘ DỮ LIỆU DƯỚI ĐÂY LÀ HƯ CẤU, chỉ dùng để chạy demo trên máy cá nhân.
 * Tên trường đại học và doanh nghiệp là các tổ chức có thật tại Hà Nội nhằm giúp
 * màn hình demo trông gần thực tế, nhưng mọi tài khoản, nhân sự, tin tuyển dụng,
 * quan hệ hợp tác và hồ sơ ứng tuyển đều do seeder tự sinh — không phản ánh hoạt
 * động, chính sách hay lời mời tuyển dụng thật của các tổ chức đó. Địa chỉ email
 * đều thuộc miền demo.local nên không thể trùng với hộp thư thật.
 *
 * Chạy: php artisan migrate:fresh --seed
 */
class DemoDataSeeder extends Seeder
{
    /** Băm mật khẩu một lần rồi dùng lại — bcrypt cost 12 rất chậm nếu lặp 60 lần. */
    private string $pw;

    private array $majors = [];

    public function run(): void
    {
        $this->pw = Hash::make('password');

        $this->command->info('  → Danh mục ngành nghề & kỹ năng');
        $this->call(MajorSeeder::class);
        $this->majors = Major::pluck('id', 'name')->all();
        $this->seedSkills();

        $this->command->info('  → Tài khoản quản trị');
        $this->seedAdmin();

        $this->command->info('  → Trường đại học & giáo vụ');
        $universities = $this->seedUniversities();

        $this->command->info('  → Doanh nghiệp & nhân sự tuyển dụng');
        $companies = $this->seedCompanies();

        $this->command->info('  → Quan hệ hợp tác');
        $this->seedCollaborations($companies, $universities);

        $this->command->info('  → Workshop hướng nghiệp');
        $this->seedWorkshops($companies, $universities);

        $this->command->info('  → Sinh viên, CV và kỹ năng');
        $students = $this->seedStudents($universities);

        $this->command->info('  → Tin tuyển dụng');
        $jobs = $this->seedJobs($companies);

        $this->command->info('  → Hồ sơ ứng tuyển & đánh giá AI');
        $this->seedApplications($students, $jobs);

        $this->command->info('  → Thông báo');
        $this->seedNotifications();

        $this->summary();
    }

    // ------------------------------------------------------------------ dùng chung

    private function user(string $name, string $email, string $role, bool $active = true): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => $this->pw,
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function majorId(string $name): int
    {
        return $this->majors[$name] ?? array_values($this->majors)[0];
    }

    // ------------------------------------------------------------------ kỹ năng

    private function seedSkills(): void
    {
        $skills = [
            // Công nghệ thông tin & dữ liệu
            'PHP', 'Laravel', 'JavaScript', 'ReactJS', 'Java', 'Python', 'C#', '.NET',
            'MySQL', 'Docker', 'Git', 'Linux', 'REST API', 'HTML/CSS', 'Figma',
            'Kiểm thử phần mềm', 'Machine Learning', 'Power BI', 'SQL',
            // Trắc địa - Bản đồ - GIS - Địa tin học
            'AutoCAD', 'MicroStation', 'ArcGIS', 'QGIS', 'GIS', 'MapInfo',
            'Trắc địa công trình', 'GNSS/GPS', 'Viễn thám', 'Trắc địa mỏ',
            // Địa chất - Dầu khí
            'Phân tích tài liệu địa vật lý', 'Petrel', 'Khoan thăm dò',
            'Mô hình địa chất', 'Thí nghiệm địa kỹ thuật', 'Khảo sát địa chất',
            // Mỏ - Tuyển khoáng - An toàn
            'Khai thác mỏ', 'Tuyển khoáng', 'Surpac', 'An toàn lao động', 'Thông gió mỏ',
            // Cơ - Điện - Tự động hoá
            'SolidWorks', 'AutoCAD Mechanical', 'PLC', 'SCADA', 'MATLAB',
            'Thiết kế mạch điện', 'Vi điều khiển',
            // Xây dựng
            'Revit', 'Plaxis', 'SAP2000', 'Dự toán xây dựng', 'Thiết kế kết cấu',
            // Môi trường
            'Đánh giá tác động môi trường', 'Quan trắc môi trường', 'Xử lý nước thải',
            // Kinh tế - Quản trị
            'Excel nâng cao', 'Nguyên lý kế toán', 'Phần mềm kế toán MISA',
            'Phân tích nghiệp vụ', 'Quản trị dự án',
            // Ngoại ngữ
            'Tiếng Anh giao tiếp', 'Tiếng Anh chuyên ngành', 'Tiếng Trung HSK4',
        ];

        foreach ($skills as $s) {
            Skill::firstOrCreate(['name' => $s]);
        }
    }

    // ------------------------------------------------------------------ quản trị

    private function seedAdmin(): void
    {
        $this->user('Quản trị hệ thống', 'admin@demo.local', 'admin');
    }

    // ------------------------------------------------------------------ trường

    private function seedUniversities(): array
    {
        // Hệ thống phục vụ riêng Trường Đại học Mỏ - Địa chất (HUMG). Kiến trúc vẫn
        // hỗ trợ nhiều trường, nhưng dữ liệu được dồn về HUMG để demo mạch lạc.
        $data = [
            [
                'key' => 'humg',
                'name' => 'Trường Đại học Mỏ - Địa chất',
                'email' => 'humg@demo.local',
                'web' => 'https://humg.edu.vn',
                'addr' => 'Số 18 Phố Viên, phường Đức Thắng, quận Bắc Từ Liêm, Hà Nội',
                'desc' => 'Trường đại học kỹ thuật đa ngành với thế mạnh truyền thống về Mỏ, Địa chất, '
                         .'Dầu khí, Trắc địa - Bản đồ, bên cạnh Công nghệ thông tin, Cơ điện, Xây dựng, '
                         .'Môi trường và Kinh tế. Trung tâm Quan hệ doanh nghiệp của trường thường xuyên '
                         .'tổ chức ngày hội việc làm và kết nối thực tập cho sinh viên năm cuối.',
                'affair' => ['Nguyễn Thị Hồng Vân', 'vp.humg@demo.local', 'Trung tâm Quan hệ doanh nghiệp & Hỗ trợ sinh viên'],
            ],
        ];

        $allMajorIds = Major::pluck('id')->all();

        $out = [];
        foreach ($data as $row) {
            $u = $this->user($row['name'], $row['email'], 'university');
            $uni = University::create([
                'user_id' => $u->id,
                'university_name' => $row['name'],
                'website' => $row['web'],
                'description' => $row['desc'],
                'address' => $row['addr'],
            ]);

            // HUMG đào tạo toàn bộ 47 ngành trong danh mục (pivot major_university)
            $uni->majors()->sync($allMajorIds);

            // Tài khoản giáo vụ — minh hoạ vai trò phụ academic_affairs
            [$affName, $affEmail, $dept] = $row['affair'];
            $affUser = $this->user($affName, $affEmail, 'academic_affairs');
            AcademicAffair::create([
                'user_id' => $affUser->id,
                'university_id' => $uni->id,
                'department' => $dept,
            ]);

            $out[$row['key']] = $uni;
        }

        return $out;
    }

    // ------------------------------------------------------------------ doanh nghiệp

    private function seedCompanies(): array
    {
        // Doanh nghiệp tuyển dụng đúng các lĩnh vực đào tạo của HUMG: mỏ - khoáng sản,
        // dầu khí, trắc địa - bản đồ - GIS, xây dựng - địa kỹ thuật, tài nguyên - môi
        // trường, cùng một vài doanh nghiệp công nghệ cho khối CNTT. Tên tổ chức là có
        // thật để màn hình demo gần thực tế; mọi tài khoản/tin tuyển dụng là hư cấu.
        $data = [
            [
                'key' => 'tkv',
                'name' => 'Tập đoàn Công nghiệp Than - Khoáng sản Việt Nam (TKV)',
                'email' => 'hr.tkv@demo.local',
                'web' => 'https://www.vinacomin.vn',
                'addr' => 'Số 226 Lê Duẩn, phường Trung Phụng, quận Đống Đa, Hà Nội',
                'desc' => 'Tập đoàn nhà nước hàng đầu về khai thác than và khoáng sản. Tuyển dụng kỹ sư '
                         .'khai thác mỏ, tuyển khoáng, cơ điện mỏ và cán bộ an toàn cho các công ty '
                         .'thành viên vùng Quảng Ninh và Tây Nguyên.',
                'hr' => ['Hoàng Minh Đức', 'ts.tkv@demo.local', 'Ban Tổ chức Nhân sự'],
            ],
            [
                'key' => 'pvep',
                'name' => 'Tổng Công ty Thăm dò Khai thác Dầu khí (PVEP)',
                'email' => 'hr.pvep@demo.local',
                'web' => 'https://www.pvep.com.vn',
                'addr' => 'Tòa nhà Viện Dầu khí, số 167 Trung Kính, quận Cầu Giấy, Hà Nội',
                'desc' => 'Đơn vị nòng cốt của Petrovietnam trong thăm dò và khai thác dầu khí. Tuyển kỹ sư '
                         .'địa vật lý, công nghệ mỏ - dầu khí và quản lý mỏ cho các dự án trong và ngoài nước.',
                'hr' => ['Nguyễn Thu Trang', 'ts.pvep@demo.local', 'Chuyên viên Tuyển dụng'],
            ],
            [
                'key' => 'pvd',
                'name' => 'Tổng Công ty CP Khoan và Dịch vụ Khoan Dầu khí (PV Drilling)',
                'email' => 'hr.pvd@demo.local',
                'web' => 'https://www.pvdrilling.com.vn',
                'addr' => 'Số 105 Láng Hạ, phường Láng Hạ, quận Đống Đa, Hà Nội',
                'desc' => 'Doanh nghiệp cung cấp dịch vụ khoan và kỹ thuật giếng khoan dầu khí. Tuyển kỹ sư '
                         .'khoan, cơ khí thiết bị khoan và kỹ thuật dầu khí cho các giàn khoan.',
                'hr' => ['Đặng Hải Nam', 'ts.pvd@demo.local', 'Phòng Nhân sự'],
            ],
            [
                'key' => 'thanglong',
                'name' => 'Công ty Cổ phần Tư vấn Trắc địa và Bản đồ Thăng Long',
                'email' => 'hr.thanglong@demo.local',
                'web' => null,
                'addr' => 'Số 25 Nguyễn Xiển, phường Hạ Đình, quận Thanh Xuân, Hà Nội',
                'desc' => 'Doanh nghiệp tư vấn khảo sát địa hình, trắc địa công trình và xây dựng cơ sở '
                         .'dữ liệu GIS, quản lý đất đai cho các dự án hạ tầng khu vực phía Bắc.',
                'hr' => ['Lý Văn Cường', 'ts.thanglong@demo.local', 'Trưởng phòng Hành chính - Nhân sự'],
            ],
            [
                'key' => 'coninco',
                'name' => 'Công ty CP Tư vấn Công nghệ, Thiết bị và Kiểm định Xây dựng (CONINCO)',
                'email' => 'hr.coninco@demo.local',
                'web' => 'https://coninco.com.vn',
                'addr' => 'Số 4 Tôn Thất Tùng, phường Kim Liên, quận Đống Đa, Hà Nội',
                'desc' => 'Doanh nghiệp tư vấn thiết kế, địa kỹ thuật và kiểm định chất lượng công trình '
                         .'xây dựng. Tuyển kỹ sư xây dựng, địa kỹ thuật và quản lý xây dựng.',
                'hr' => ['Trịnh Quốc Khánh', 'ts.coninco@demo.local', 'Phòng Tổ chức - Hành chính'],
            ],
            [
                'key' => 'tnmt',
                'name' => 'Tổng Công ty Tài nguyên và Môi trường Việt Nam (TMV)',
                'email' => 'hr.tnmt@demo.local',
                'web' => 'https://tnmt.com.vn',
                'addr' => 'Số 85 Nguyễn Chí Thanh, phường Láng Hạ, quận Đống Đa, Hà Nội',
                'desc' => 'Doanh nghiệp hoạt động trong đo đạc bản đồ, quản lý tài nguyên, đánh giá và '
                         .'quan trắc môi trường. Tuyển kỹ sư môi trường, quản lý đất đai và tài nguyên khoáng sản.',
                'hr' => ['Vũ Thị Ngọc Ánh', 'ts.tnmt@demo.local', 'Chuyên viên Nhân sự'],
            ],
            [
                'key' => 'fpt',
                'name' => 'Công ty TNHH Phần mềm FPT (FPT Software)',
                'email' => 'hr.fpt@demo.local',
                'web' => 'https://fptsoftware.com',
                'addr' => 'Tòa nhà FPT, Khu Công nghệ cao Hòa Lạc, huyện Thạch Thất, Hà Nội',
                'desc' => 'Công ty phần mềm lớn nhất Việt Nam. Chương trình FPT Fresher tuyển sinh viên '
                         .'khối Công nghệ thông tin và Khoa học dữ liệu mới tốt nghiệp theo nhiều đợt trong năm.',
                'hr' => ['Bùi Thị Phương Thảo', 'ts.fpt@demo.local', 'Chuyên viên Tuyển dụng'],
            ],
            [
                'key' => 'viettel',
                'name' => 'Tổng Công ty Giải pháp Doanh nghiệp Viettel',
                'email' => 'hr.viettel@demo.local',
                'web' => 'https://viettelsolutions.vn',
                'addr' => 'Số 1 Trần Hữu Dực, phường Mỹ Đình 2, quận Nam Từ Liêm, Hà Nội',
                'desc' => 'Đơn vị thành viên của Tập đoàn Viettel, cung cấp giải pháp chuyển đổi số, tự động '
                         .'hoá và IoT cho khối chính phủ và doanh nghiệp. Tuyển kỹ sư CNTT và điều khiển tự động hoá.',
                'hr' => ['Ngô Thị Lan Hương', 'ts.viettel@demo.local', 'Phụ trách Tuyển dụng khối Kỹ thuật'],
            ],
        ];

        $out = [];
        foreach ($data as $row) {
            $u = $this->user($row['name'], $row['email'], 'company');
            $co = Company::create([
                'user_id' => $u->id,
                'company_name' => $row['name'],
                'website' => $row['web'],
                'description' => $row['desc'],
                'address' => $row['addr'],
            ]);

            // Tài khoản nhân viên tuyển dụng — minh hoạ vai trò phụ hiring
            [$hrName, $hrEmail, $position] = $row['hr'];
            $hrUser = $this->user($hrName, $hrEmail, 'hiring');
            Hiring::create([
                'user_id' => $hrUser->id,
                'company_id' => $co->id,
                'position' => $position,
            ]);

            $out[$row['key']] = $co;
        }

        // Một hồ sơ doanh nghiệp đang chờ quản trị viên phê duyệt — để demo màn hình Duyệt tài khoản
        $p1 = $this->user('Công ty CP Địa chất và Khoáng sản Đông Dương', 'hr.dongduong@demo.local', 'company', false);
        Company::create([
            'user_id' => $p1->id,
            'company_name' => 'Công ty CP Địa chất và Khoáng sản Đông Dương',
            'address' => 'Số 67 Phố Vọng, phường Phương Liệt, quận Thanh Xuân, Hà Nội',
            'description' => 'Tư vấn thăm dò địa chất, đánh giá trữ lượng và khai thác khoáng sản.',
        ]);

        return $out;
    }

    // ------------------------------------------------------------------ hợp tác

    private function seedCollaborations(array $co, array $uni): void
    {
        // [công ty, trường, trạng thái, bên khởi tạo, số ngày trước]
        // Toàn bộ quan hệ hợp tác xoay quanh HUMG.
        $rows = [
            ['tkv', 'humg', 'approved', 'company', 96],
            ['pvep', 'humg', 'approved', 'university', 61],
            ['pvd', 'humg', 'approved', 'company', 44],
            ['thanglong', 'humg', 'approved', 'company', 29],
            ['coninco', 'humg', 'approved', 'university', 52],
            ['tnmt', 'humg', 'approved', 'company', 18],

            // Đang chờ trường/doanh nghiệp phản hồi
            ['fpt', 'humg', 'pending', 'company', 6],

            // Đã bị từ chối — minh hoạ quy tắc chờ 30 ngày mới gửi lại
            ['viettel', 'humg', 'rejected', 'company', 12],
        ];

        foreach ($rows as [$c, $u, $status, $by, $days]) {
            $at = now()->subDays($days);
            Collaboration::create([
                'company_id' => $co[$c]->id,
                'university_id' => $uni[$u]->id,
                'status' => $status,
                'initiated_by' => $by,
                'created_at' => $at,
                'updated_at' => $at->copy()->addDays(min(3, $days)),
            ]);
        }
    }

    // ------------------------------------------------------------------ workshop

    private function seedWorkshops(array $co, array $uni): void
    {
        // Toàn bộ sự kiện do HUMG tổ chức.
        $rows = [
            ['humg', 'tkv', 'Ngày hội Việc làm & Kết nối Doanh nghiệp HUMG 2026',
                'Sự kiện thường niên quy tụ hơn 40 doanh nghiệp khối Mỏ - Địa chất - Dầu khí - Xây dựng '
                .'tuyển dụng trực tiếp tại sân trường. Sinh viên năm 3, năm 4 mang theo CV để phỏng vấn nhanh.', 14],
            ['humg', 'pvep', 'Hội thảo: Cơ hội nghề nghiệp ngành Dầu khí và Địa vật lý',
                'Chia sẻ từ kỹ sư đang làm việc tại doanh nghiệp về lộ trình nghề nghiệp, các kỹ năng '
                .'cần chuẩn bị và cách viết CV thuyết phục cho khối dầu khí.', 27],
            ['humg', null, 'Workshop: Kỹ năng phỏng vấn và đàm phán lương cho sinh viên mới ra trường',
                'Buổi thực hành phỏng vấn thử với phản hồi trực tiếp từ chuyên viên nhân sự.', 41],
            ['humg', 'thanglong', 'Tech Talk: Ứng dụng GIS và viễn thám trong quản lý tài nguyên',
                'Giới thiệu các công cụ ArcGIS, QGIS và quy trình xây dựng cơ sở dữ liệu không gian '
                .'trong các dự án hạ tầng và quản lý đất đai.', 9],
            ['humg', 'coninco', 'Seminar: Địa kỹ thuật và an toàn trong công trình ngầm đô thị',
                'Chia sẻ kinh nghiệm khảo sát địa chất công trình và thiết kế công trình ngầm.', 20],
            // Sự kiện đã diễn ra
            ['humg', 'tnmt', 'Hội thảo: Chuyển đổi số trong quan trắc và quản lý môi trường',
                'Tổng kết chương trình đã diễn ra với hơn 200 sinh viên tham dự.', -18],
            ['humg', 'fpt', 'FPT Software Career Day tại HUMG 2026',
                'Chương trình tuyển dụng Fresher khối Công nghệ thông tin đợt 1 năm 2026.', -35],
        ];

        foreach ($rows as [$u, $c, $title, $desc, $inDays]) {
            $date = now()->addDays($inDays)->startOfDay();
            Workshop::create([
                'university_id' => $uni[$u]->id,
                'company_id' => $c ? $co[$c]->id : null,
                'title' => $title,
                'description' => $desc,
                'date' => $date,
                'scheduled_at' => $date->copy()->setTime(8, 30),
                'created_at' => now()->subDays(max(1, abs($inDays) + 10)),
            ]);
        }
    }

    // ------------------------------------------------------------------ sinh viên

    /** @return Student[] */
    private function seedStudents(array $uni): array
    {
        // [họ tên, trường, ngành, mã SV, GPA, kỹ năng] — toàn bộ là sinh viên HUMG,
        // trải đều các khoa để minh hoạ bức tranh tuyển dụng đa ngành của trường.
        $rows = [
            // Khoa Mỏ
            ['Nguyễn Văn An',       'humg', 'Kỹ thuật mỏ',            '2158030101', 3.15, ['Khai thác mỏ', 'Surpac', 'AutoCAD', 'An toàn lao động']],
            ['Trần Thị Bích Ngọc',  'humg', 'Kỹ thuật tuyển khoáng',  '2158030102', 3.42, ['Tuyển khoáng', 'Khảo sát địa chất', 'Excel nâng cao']],
            ['Lê Minh Hoàng',       'humg', 'An toàn - Vệ sinh lao động', '2158030103', 3.05, ['An toàn lao động', 'Thông gió mỏ', 'Tiếng Anh giao tiếp']],
            // Khoa Khoa học và Kỹ thuật Địa chất
            ['Phạm Thu Hà',         'humg', 'Kỹ thuật địa chất',      '2158040104', 3.58, ['Khảo sát địa chất', 'Mô hình địa chất', 'ArcGIS', 'AutoCAD']],
            ['Đặng Thị Kim Chi',    'humg', 'Địa chất học',           '2158040110', 3.47, ['Khảo sát địa chất', 'Mô hình địa chất', 'AutoCAD']],
            // Khoa Dầu khí và Năng lượng
            ['Hoàng Đức Duy',       'humg', 'Kỹ thuật địa vật lý',    '2158010105', 3.33, ['Phân tích tài liệu địa vật lý', 'Petrel', 'MATLAB']],
            ['Vũ Thị Thanh Mai',    'humg', 'Kỹ thuật dầu khí',       '2158010106', 3.64, ['Khoan thăm dò', 'Petrel', 'Tiếng Anh chuyên ngành']],
            ['Đỗ Quang Huy',        'humg', 'Kỹ thuật dầu khí',       '2158010107', 2.95, ['Khoan thăm dò', 'Mô hình địa chất', 'AutoCAD']],
            // Khoa Trắc địa - Bản đồ và Quản lý đất đai
            ['Ngô Thị Phương Linh', 'humg', 'Kỹ thuật trắc địa - bản đồ', '2158050108', 3.47, ['Trắc địa công trình', 'GNSS/GPS', 'AutoCAD', 'MicroStation']],
            ['Bùi Văn Thắng',       'humg', 'Kỹ thuật trắc địa - bản đồ', '2158050109', 3.21, ['MicroStation', 'ArcGIS', 'Trắc địa công trình']],
            ['Nguyễn Thị Hải Yến',  'humg', 'Địa tin học',            '2158050111', 3.71, ['ArcGIS', 'QGIS', 'GIS', 'SQL']],
            ['Trịnh Bá Long',       'humg', 'Quản lý đất đai',        '2158050112', 3.11, ['MapInfo', 'GIS', 'Phân tích nghiệp vụ']],
            // Khoa Công nghệ thông tin
            ['Lý Thị Hồng Nhung',   'humg', 'Công nghệ thông tin',    '2158020113', 3.52, ['Java', 'MySQL', 'Git', 'HTML/CSS']],
            ['Nguyễn Đình Phúc',    'humg', 'Công nghệ thông tin',    '2258020114', 3.29, ['PHP', 'Laravel', 'JavaScript', 'MySQL']],
            ['Phan Thị Diệu Linh',  'humg', 'Công nghệ thông tin',    '2258020115', 3.18, ['ReactJS', 'JavaScript', 'HTML/CSS', 'Figma']],
            ['Trần Anh Tuấn',       'humg', 'Khoa học dữ liệu',       '2258020116', 3.83, ['Python', 'Machine Learning', 'Power BI', 'SQL']],
            // Khoa Cơ điện
            ['Nguyễn Hữu Đạt',      'humg', 'Kỹ thuật điều khiển và tự động hoá', '2158060117', 3.40, ['PLC', 'SCADA', 'MATLAB', 'Vi điều khiển']],
            ['Lê Thị Quỳnh Anh',    'humg', 'Kỹ thuật điện',          '2158060118', 3.26, ['Thiết kế mạch điện', 'AutoCAD', 'PLC']],
            ['Trương Công Minh',    'humg', 'Kỹ thuật cơ điện tử',    '2158060119', 3.55, ['SolidWorks', 'PLC', 'Vi điều khiển']],
            ['Đinh Thị Thu Phương', 'humg', 'Kỹ thuật cơ khí',        '2158060120', 3.02, ['SolidWorks', 'AutoCAD Mechanical']],
            // Khoa Xây dựng
            ['Cao Xuân Trường',     'humg', 'Kỹ thuật xây dựng',      '2158070121', 3.34, ['Revit', 'SAP2000', 'Thiết kế kết cấu', 'AutoCAD']],
            ['Nguyễn Thị Vân Anh',  'humg', 'Địa kỹ thuật xây dựng',  '2158070122', 3.49, ['Plaxis', 'Thí nghiệm địa kỹ thuật', 'AutoCAD']],
            ['Hà Minh Quân',        'humg', 'Quản lý xây dựng',       '2158070123', 3.12, ['Dự toán xây dựng', 'Quản trị dự án', 'Excel nâng cao']],
            // Khoa Môi trường
            ['Vương Thị Thùy Dung', 'humg', 'Kỹ thuật môi trường',    '2158090124', 3.60, ['Quan trắc môi trường', 'Xử lý nước thải', 'Đánh giá tác động môi trường']],
            ['Nguyễn Thị Mỹ Duyên', 'humg', 'Quản lý tài nguyên và môi trường', '2158090125', 3.38, ['Đánh giá tác động môi trường', 'GIS', 'Phân tích nghiệp vụ']],
            // Khoa Kinh tế - Quản trị kinh doanh
            ['Đặng Thùy Dương',     'humg', 'Kế toán',                '2158080126', 3.66, ['Nguyên lý kế toán', 'Phần mềm kế toán MISA', 'Excel nâng cao']],
            ['Nguyễn Trọng Nghĩa',  'humg', 'Quản trị kinh doanh',    '2158080127', 3.20, ['Phân tích nghiệp vụ', 'Excel nâng cao', 'Tiếng Anh giao tiếp']],
        ];

        $skillIds = Skill::pluck('id', 'name')->all();
        Storage::disk(Resume::DISK)->makeDirectory('resumes');

        $students = [];
        foreach ($rows as $i => [$name, $uniKey, $majorName, $code, $gpa, $skills]) {
            $email = $this->emailFromName($name, $i);
            $u = $this->user($name, $email, 'student');

            $st = Student::create([
                'user_id' => $u->id,
                'university_id' => $uni[$uniKey]->id,
                'major_id' => $this->majorId($majorName),
                'student_code' => $code,
                'gpa' => $gpa,
            ]);

            $ids = array_values(array_filter(array_map(fn ($s) => $skillIds[$s] ?? null, $skills)));
            $st->skills()->sync($ids);

            $this->makeResume($st, $name, $majorName, $uni[$uniKey]->university_name, $gpa, $skills);

            $students[] = $st;
        }

        return $students;
    }

    /** Sinh địa chỉ email từ tên tiếng Việt: "Nguyễn Văn An" -> an.nv01@demo.local */
    private function emailFromName(string $name, int $i): string
    {
        $parts = explode(' ', Str::lower(Str::ascii($name)));
        $given = array_pop($parts);
        $initials = implode('', array_map(fn ($p) => $p[0] ?? '', $parts));

        return sprintf('%s.%s%02d@demo.local', $given, $initials, $i + 1);
    }

    /**
     * Tạo hồ sơ CV: một tệp PDF thật để nút "Xem CV" mở được, kèm phần nội dung
     * văn bản (cột content) chính là dữ liệu mà dịch vụ AI dùng để chấm điểm.
     */
    private function makeResume(Student $st, string $name, string $major, string $uniName, float $gpa, array $skills): void
    {
        $file = 'resumes/cv_'.$st->student_code.'_'.Str::random(8).'.pdf';
        Storage::disk(Resume::DISK)->put($file, $this->buildPdf($name, $major, $uniName, $gpa, $skills));

        $content = "HỒ SƠ ỨNG VIÊN\n"
            ."Họ và tên: {$name}\n"
            ."Trường: {$uniName}\n"
            ."Chuyên ngành: {$major} — Điểm trung bình tích lũy: {$gpa}/4.0\n\n"
            ."MỤC TIÊU NGHỀ NGHIỆP\n"
            .'Tìm kiếm vị trí thực tập sinh hoặc kỹ sư mới tốt nghiệp đúng chuyên ngành '
            ."{$major}, mong muốn được tham gia dự án thực tế để tích lũy kinh nghiệm và "
            ."phát triển lên vị trí kỹ sư chính thức trong 2 năm tới.\n\n"
            ."KỸ NĂNG CHUYÊN MÔN\n- ".implode("\n- ", $skills)."\n\n"
            ."DỰ ÁN ĐÃ THỰC HIỆN\n"
            .'- Đồ án môn học: xây dựng ứng dụng web quản lý theo mô hình MVC, có phân quyền '
            ."người dùng và kết nối cơ sở dữ liệu quan hệ.\n"
            .'- Bài tập lớn nhóm 4 thành viên: phân tích yêu cầu, thiết kế cơ sở dữ liệu và '
            ."lập trình các chức năng chính; sử dụng Git để quản lý mã nguồn.\n\n"
            ."HOẠT ĐỘNG\nThành viên câu lạc bộ Tin học của trường, tham gia hỗ trợ tổ chức "
            ."ngày hội việc làm thường niên.\n";

        Resume::create([
            'student_id' => $st->id,
            'file_path' => $file,
            'original_name' => 'CV_'.str_replace(' ', '_', Str::ascii($name)).'.pdf',
            'content' => $content,
            'is_default' => true,
        ]);
    }

    /** Dựng một tệp PDF một trang hợp lệ (không dùng thư viện ngoài). */
    private function buildPdf(string $name, string $major, string $uniName, float $gpa, array $skills): string
    {
        // Font chuẩn của PDF không có sẵn dấu tiếng Việt nên bỏ dấu cho phần hiển thị.
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($s));

        $lines = [
            [24, 'CURRICULUM VITAE'],
            [14, $esc($name)],
            [11, 'Truong: '.$esc($uniName)],
            [11, 'Chuyen nganh: '.$esc($major).'  |  GPA: '.$gpa.'/4.0'],
            [11, ''],
            [12, 'KY NANG'],
        ];
        foreach ($skills as $s) {
            $lines[] = [11, '  - '.$esc($s)];
        }
        $lines[] = [11, ''];
        $lines[] = [12, 'MUC TIEU NGHE NGHIEP'];
        $lines[] = [11, '  Tim vi tri thuc tap / ky su moi tot nghiep dung chuyen nganh.'];
        $lines[] = [11, ''];
        $lines[] = [9, '(Tep CV mau do he thong Auto Career Bridge sinh ra de trinh dien.)'];

        $stream = "BT\n";
        $y = 780;
        foreach ($lines as [$size, $text]) {
            $stream .= sprintf("/F1 %d Tf\n1 0 0 1 60 %d Tm\n(%s) Tj\n", $size, $y, $text);
            $y -= $size + 8;
        }
        $stream .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
                .'/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n"
              ."startxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    // ------------------------------------------------------------------ tin tuyển dụng

    /** @return Job[] */
    private function seedJobs(array $co): array
    {
        // [công ty, tiêu đề, ngành, đã duyệt?, số ngày trước, mô tả, yêu cầu]
        // Tin tuyển dụng thuộc đúng các lĩnh vực đào tạo của HUMG.
        $rows = [
            // --- TKV: Mỏ - Tuyển khoáng - An toàn - Cơ điện mỏ - Kế toán ---
            ['tkv', 'Kỹ sư Khai thác mỏ', 'Kỹ thuật mỏ', true, 26,
                ['Tham gia thiết kế và giám sát hộ chiếu khai thác tại mỏ lộ thiên/hầm lò',
                    'Lập kế hoạch khai thác theo tiến độ sản xuất',
                    'Phối hợp đảm bảo an toàn và hiệu quả khai thác'],
                ['Tốt nghiệp ngành Kỹ thuật mỏ',
                    'Biết sử dụng phần mềm thiết kế mỏ (Surpac/AutoCAD)',
                    'Sẵn sàng làm việc tại khu vực mỏ Quảng Ninh']],

            ['tkv', 'Kỹ sư Tuyển khoáng', 'Kỹ thuật tuyển khoáng', true, 21,
                ['Vận hành và tối ưu dây chuyền tuyển khoáng',
                    'Phân tích mẫu, theo dõi chỉ tiêu công nghệ tuyển'],
                ['Tốt nghiệp ngành Kỹ thuật tuyển khoáng',
                    'Nắm vững quy trình tuyển trọng lực, tuyển nổi',
                    'Cẩn thận, chịu được áp lực sản xuất']],

            ['tkv', 'Cán bộ An toàn - Bảo hộ lao động', 'An toàn - Vệ sinh lao động', true, 12,
                ['Xây dựng và giám sát thực hiện quy trình an toàn tại mỏ',
                    'Tổ chức huấn luyện an toàn - vệ sinh lao động',
                    'Điều tra, thống kê và đề xuất phòng ngừa sự cố'],
                ['Tốt nghiệp ngành An toàn - Vệ sinh lao động hoặc Kỹ thuật mỏ',
                    'Nắm quy định pháp luật về an toàn lao động',
                    'Kỹ năng quan sát và lập báo cáo tốt']],

            ['tkv', 'Kỹ sư Cơ điện mỏ', 'Kỹ thuật điện', true, 18,
                ['Quản lý, bảo trì hệ thống điện và thiết bị cơ điện tại mỏ',
                    'Xử lý sự cố điện đảm bảo sản xuất liên tục'],
                ['Tốt nghiệp ngành Kỹ thuật điện',
                    'Đọc được bản vẽ điện, biết về PLC là lợi thế',
                    'Có thể làm việc theo ca tại hiện trường']],

            ['tkv', 'Thực tập sinh Kế toán', 'Kế toán', true, 9,
                ['Hỗ trợ nhập liệu, đối chiếu chứng từ tại công ty thành viên',
                    'Tham gia lập báo cáo chi phí sản xuất định kỳ'],
                ['Sinh viên năm cuối ngành Kế toán',
                    'Sử dụng tốt Excel, biết phần mềm kế toán là lợi thế',
                    'Cẩn thận, trung thực']],

            // --- PVEP / PV Drilling: Dầu khí - Địa vật lý - Cơ khí ---
            ['pvep', 'Kỹ sư Địa vật lý giếng khoan', 'Kỹ thuật địa vật lý', true, 24,
                ['Minh giải tài liệu địa vật lý giếng khoan',
                    'Tham gia đánh giá vỉa chứa dầu khí',
                    'Phối hợp với đội khoan tại hiện trường'],
                ['Tốt nghiệp ngành Kỹ thuật địa vật lý',
                    'Biết xử lý, minh giải tài liệu địa vật lý',
                    'Tiếng Anh chuyên ngành đọc hiểu tốt']],

            ['pvep', 'Kỹ sư Công nghệ mỏ - Khai thác dầu khí', 'Kỹ thuật dầu khí', true, 17,
                ['Theo dõi và tối ưu chế độ khai thác giếng dầu khí',
                    'Tính toán các thông số công nghệ khai thác'],
                ['Tốt nghiệp ngành Kỹ thuật dầu khí',
                    'Nắm nguyên lý khai thác dầu khí',
                    'Chịu được công tác xa, làm việc theo ca']],

            ['pvd', 'Kỹ sư Khoan (Drilling Engineer)', 'Kỹ thuật dầu khí', true, 8,
                ['Lập và giám sát chương trình khoan',
                    'Theo dõi thông số khoan, xử lý sự cố giếng khoan'],
                ['Tốt nghiệp ngành Kỹ thuật dầu khí',
                    'Hiểu quy trình khoan thăm dò - khai thác',
                    'Sẵn sàng làm việc trên giàn khoan']],

            ['pvd', 'Kỹ sư Cơ khí thiết bị khoan', 'Kỹ thuật cơ khí', true, 28,
                ['Bảo dưỡng, sửa chữa thiết bị cơ khí trên giàn khoan',
                    'Lập kế hoạch bảo trì định kỳ'],
                ['Tốt nghiệp ngành Kỹ thuật cơ khí',
                    'Đọc bản vẽ cơ khí, biết SolidWorks là lợi thế',
                    'Sức khỏe tốt, sẵn sàng công tác biển']],

            // --- Thăng Long: Trắc địa - GIS - Đất đai ---
            ['thanglong', 'Kỹ sư Trắc địa - Bản đồ', 'Kỹ thuật trắc địa - bản đồ', true, 23,
                ['Đo đạc khảo sát địa hình phục vụ dự án hạ tầng',
                    'Xử lý số liệu và biên tập bản đồ số',
                    'Đi công tác tại các tỉnh phía Bắc theo dự án'],
                ['Tốt nghiệp ngành Kỹ thuật trắc địa - bản đồ',
                    'Thành thạo AutoCAD, MicroStation, máy toàn đạc/GNSS',
                    'Có chứng chỉ hành nghề là lợi thế']],

            ['thanglong', 'Chuyên viên GIS - Địa tin học', 'Địa tin học', true, 14,
                ['Xây dựng và quản trị cơ sở dữ liệu không gian (GIS)',
                    'Phân tích dữ liệu địa lý phục vụ quy hoạch'],
                ['Tốt nghiệp ngành Địa tin học hoặc Trắc địa - Bản đồ',
                    'Thành thạo ArcGIS hoặc QGIS',
                    'Hiểu về hệ tọa độ và phép chiếu bản đồ']],

            ['thanglong', 'Chuyên viên Quản lý đất đai', 'Quản lý đất đai', true, 10,
                ['Lập hồ sơ địa chính, bản đồ địa chính',
                    'Hỗ trợ công tác đo đạc, cấp giấy chứng nhận'],
                ['Tốt nghiệp ngành Quản lý đất đai',
                    'Biết MapInfo/GIS và nghiệp vụ địa chính',
                    'Cẩn thận, giao tiếp tốt']],

            // --- CONINCO: Xây dựng - Địa kỹ thuật - Quản lý xây dựng - Kinh doanh ---
            ['coninco', 'Kỹ sư Xây dựng', 'Kỹ thuật xây dựng', true, 22,
                ['Tham gia thiết kế, giám sát thi công công trình dân dụng/công nghiệp',
                    'Bóc tách khối lượng và lập hồ sơ kỹ thuật'],
                ['Tốt nghiệp ngành Kỹ thuật xây dựng',
                    'Sử dụng AutoCAD, biết Revit/SAP2000 là lợi thế',
                    'Đọc hiểu bản vẽ kết cấu']],

            ['coninco', 'Kỹ sư Địa kỹ thuật công trình', 'Địa kỹ thuật xây dựng', true, 15,
                ['Khảo sát địa chất công trình, thí nghiệm địa kỹ thuật',
                    'Phân tích ổn định nền móng'],
                ['Tốt nghiệp ngành Địa kỹ thuật xây dựng',
                    'Biết phần mềm Plaxis là lợi thế',
                    'Sẵn sàng đi khảo sát hiện trường']],

            ['coninco', 'Kỹ sư Quản lý xây dựng (QS)', 'Quản lý xây dựng', true, 19,
                ['Lập dự toán, quản lý khối lượng và chi phí dự án',
                    'Theo dõi tiến độ và hồ sơ thanh quyết toán'],
                ['Tốt nghiệp ngành Quản lý xây dựng',
                    'Thành thạo lập dự toán, Excel nâng cao',
                    'Tư duy mạch lạc, cẩn thận']],

            ['coninco', 'Chuyên viên Kinh doanh - Phát triển dự án', 'Quản trị kinh doanh', true, 7,
                ['Tìm kiếm, phát triển cơ hội hợp tác dự án tư vấn',
                    'Chuẩn bị hồ sơ năng lực và đấu thầu'],
                ['Tốt nghiệp ngành Quản trị kinh doanh hoặc kỹ thuật',
                    'Kỹ năng giao tiếp, đàm phán tốt',
                    'Sử dụng tốt tin học văn phòng']],

            // --- TN&MT: Môi trường - Quản lý tài nguyên ---
            ['tnmt', 'Kỹ sư Môi trường', 'Kỹ thuật môi trường', true, 20,
                ['Thực hiện quan trắc, lấy mẫu và phân tích môi trường',
                    'Tham gia lập báo cáo đánh giá tác động môi trường (ĐTM)'],
                ['Tốt nghiệp ngành Kỹ thuật môi trường',
                    'Biết quy trình quan trắc, xử lý nước thải',
                    'Sẵn sàng đi hiện trường']],

            ['tnmt', 'Chuyên viên Quản lý Tài nguyên & Môi trường', 'Quản lý tài nguyên và môi trường', true, 11,
                ['Xây dựng, cập nhật cơ sở dữ liệu tài nguyên - môi trường',
                    'Hỗ trợ thẩm định hồ sơ môi trường'],
                ['Tốt nghiệp ngành Quản lý tài nguyên và môi trường',
                    'Biết GIS là lợi thế',
                    'Kỹ năng phân tích và lập báo cáo tốt']],

            // --- FPT / Viettel: CNTT - Khoa học dữ liệu - Tự động hoá ---
            ['fpt', 'Fresher Developer (Java/.NET)', 'Công nghệ thông tin', true, 25,
                ['Tham gia phát triển module phần mềm cho khách hàng trong và ngoài nước',
                    'Được đào tạo trước khi vào dự án chính thức'],
                ['Sinh viên năm cuối hoặc đã tốt nghiệp ngành Công nghệ thông tin',
                    'Nắm lập trình hướng đối tượng và cơ sở dữ liệu',
                    'Tiếng Anh giao tiếp là lợi thế']],

            ['fpt', 'Thực tập sinh Khoa học dữ liệu', 'Khoa học dữ liệu', true, 13,
                ['Thu thập, làm sạch dữ liệu và xây dựng báo cáo trực quan',
                    'Hỗ trợ huấn luyện mô hình học máy cơ bản'],
                ['Sinh viên năm cuối ngành Khoa học dữ liệu hoặc CNTT',
                    'Biết Python và SQL',
                    'Có kiến thức thống kê/Machine Learning cơ bản']],

            ['viettel', 'Kỹ sư Điều khiển & Tự động hoá', 'Kỹ thuật điều khiển và tự động hoá', true, 16,
                ['Thiết kế, lập trình hệ thống điều khiển tự động (PLC/SCADA)',
                    'Triển khai, vận hành thử tại hiện trường'],
                ['Tốt nghiệp ngành Kỹ thuật điều khiển và tự động hoá',
                    'Biết lập trình PLC, SCADA',
                    'Có tư duy hệ thống, ham học hỏi']],

            // --- Đang chờ quản trị viên duyệt — demo màn hình Kiểm duyệt tin ---
            ['pvep', 'Kỹ sư Địa chất mỏ', 'Kỹ thuật địa chất', false, 2,
                ['Nghiên cứu cấu trúc địa chất khu vực thăm dò',
                    'Lập bản đồ và mô hình địa chất'],
                ['Tốt nghiệp ngành Kỹ thuật địa chất',
                    'Biết phần mềm mô hình địa chất là lợi thế',
                    'Sẵn sàng công tác thực địa']],

            ['tnmt', 'Chuyên viên Quản lý tài nguyên khoáng sản', 'Quản lý tài nguyên khoáng sản', false, 1,
                ['Thẩm định hồ sơ cấp phép thăm dò, khai thác khoáng sản',
                    'Theo dõi hoạt động khai thác theo giấy phép'],
                ['Tốt nghiệp ngành Quản lý tài nguyên khoáng sản hoặc Địa chất',
                    'Nắm quy định pháp luật về khoáng sản',
                    'Kỹ năng soạn thảo văn bản tốt']],

            ['fpt', 'Thực tập sinh Phát triển Web', 'Công nghệ thông tin', false, 3,
                ['Phát triển giao diện và API cho ứng dụng web',
                    'Tham gia kiểm thử và sửa lỗi'],
                ['Sinh viên năm 3, năm 4 ngành Công nghệ thông tin',
                    'Biết HTML/CSS, JavaScript',
                    'Chủ động, ham học hỏi']],
        ];

        $jobs = [];
        foreach ($rows as [$c, $title, $majorName, $approved, $days, $desc, $req]) {
            $at = now()->subDays($days);
            $jobs[] = Job::create([
                'company_id' => $co[$c]->id,
                'major_id' => $this->majorId($majorName),
                'title' => $title,
                'description' => $this->html('Mô tả công việc', $desc),
                'requirements' => $this->html('Yêu cầu ứng viên', $req),
                'is_approved' => $approved,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        return $jobs;
    }

    /** Nội dung dạng HTML giống hệt thứ CKEditor sinh ra và HTMLPurifier cho phép. */
    private function html(string $heading, array $items): string
    {
        $li = implode('', array_map(fn ($i) => '<li>'.e($i).'</li>', $items));

        return "<h3>{$heading}</h3><ul>{$li}</ul>";
    }

    // ------------------------------------------------------------------ ứng tuyển

    private function seedApplications(array $students, array $jobs): void
    {
        $openJobs = array_values(array_filter($jobs, fn ($j) => $j->is_approved));
        mt_srand(20260812); // cố định để mỗi lần seed cho ra cùng một bộ dữ liệu

        $reviews = [
            'high' => [
                'Ứng viên có nền tảng vững về các công nghệ cốt lõi mà vị trí yêu cầu, đã thực hành qua đồ án môn học có sản phẩm cụ thể. Điểm trung bình khá tốt, kỹ năng liệt kê trong CV trùng khớp phần lớn với yêu cầu bắt buộc. Điểm cần lưu ý là chưa có kinh nghiệm làm việc trong dự án thực tế nhiều thành viên.',
                'Hồ sơ thể hiện rõ định hướng đúng chuyên ngành. Các kỹ năng chính đều xuất hiện trong yêu cầu công việc, có kinh nghiệm sử dụng công cụ quản lý mã nguồn. Đề xuất mời phỏng vấn để đánh giá thêm khả năng giải quyết vấn đề thực tế.',
            ],
            'mid' => [
                'Ứng viên đáp ứng được khoảng một nửa yêu cầu bắt buộc. Có nền tảng lập trình cơ bản nhưng còn thiếu kinh nghiệm với framework mà vị trí này sử dụng hằng ngày. Có thể cân nhắc nếu doanh nghiệp chấp nhận đào tạo thêm trong 1-2 tháng đầu.',
                'Hồ sơ ở mức trung bình khá. Kiến thức nền tương đối ổn, tuy nhiên phần kỹ năng chuyên sâu mà vị trí yêu cầu chưa được thể hiện rõ trong CV. Nên trao đổi thêm ở vòng phỏng vấn để làm rõ mức độ thành thạo thực tế.',
            ],
            'low' => [
                'Chuyên ngành và bộ kỹ năng trong CV lệch khá xa so với yêu cầu của vị trí. Ứng viên thiếu hầu hết các công nghệ cốt lõi được nêu trong phần yêu cầu bắt buộc. Chưa phù hợp với vị trí này ở thời điểm hiện tại.',
                'Hồ sơ chưa đáp ứng các yêu cầu bắt buộc. Kinh nghiệm và kỹ năng được liệt kê thuộc lĩnh vực khác với mô tả công việc. Khuyến nghị ứng viên tham khảo các vị trí đúng chuyên ngành hơn trên hệ thống.',
            ],
        ];

        $made = [];
        foreach ($students as $st) {
            // Mỗi sinh viên nộp 2-5 hồ sơ, ưu tiên tin đúng chuyên ngành.
            $sameMajor = array_values(array_filter($openJobs, fn ($j) => $j->major_id === $st->major_id));
            $others = array_values(array_filter($openJobs, fn ($j) => $j->major_id !== $st->major_id));
            shuffle($sameMajor);
            shuffle($others);

            $picked = array_slice(array_merge($sameMajor, $others), 0, mt_rand(2, 5));

            foreach ($picked as $job) {
                $key = $job->id.'-'.$st->id;
                if (isset($made[$key])) {
                    continue;
                }
                $made[$key] = true;

                $isMatch = $job->major_id === $st->major_id;
                // Điểm phù hợp: đúng ngành + GPA cao thì điểm cao.
                $base = $isMatch ? 68 : 34;
                $score = min(97, max(18, (int) round($base + ($st->gpa - 3.0) * 22 + mt_rand(-9, 9))));

                $band = $score >= 72 ? 'high' : ($score >= 48 ? 'mid' : 'low');

                // Khoảng 8% hồ sơ chưa chấm được điểm — minh hoạ cách hệ thống
                // ứng xử khi dịch vụ AI không phản hồi (không bịa ra điểm số).
                $unscored = mt_rand(1, 100) <= 8;

                $createdAt = now()->subDays(mt_rand(0, 29))->subHours(mt_rand(0, 23));

                // Hồ sơ nộp lâu thì đã được xử lý; hồ sơ mới thì còn chờ.
                $ageDays = $createdAt->diffInDays(now());
                if ($ageDays > 12) {
                    $status = $score >= 72 ? 'accepted' : 'rejected';
                } elseif ($ageDays > 5) {
                    $status = mt_rand(1, 100) <= 55 ? 'reviewed' : ($score >= 72 ? 'accepted' : 'rejected');
                } else {
                    $status = 'pending';
                }
                if ($unscored && $status !== 'pending') {
                    $status = 'reviewed';
                }

                $feedback = null;
                if ($status === 'accepted') {
                    $feedback = 'Hồ sơ phù hợp với vị trí. Bộ phận nhân sự sẽ liên hệ qua email '
                              .'để hẹn lịch phỏng vấn vòng 1 trong tuần tới.';
                } elseif ($status === 'rejected') {
                    $feedback = 'Cảm ơn bạn đã quan tâm tới vị trí. Rất tiếc hồ sơ lần này chưa '
                              .'phù hợp với yêu cầu. Chúc bạn sớm tìm được công việc như ý.';
                }

                Application::create([
                    'job_id' => $job->id,
                    'student_id' => $st->id,
                    'resume_id' => $st->resumes()->where('is_default', true)->value('id'),
                    'status' => $status,
                    'ai_score' => $unscored ? null : $score,
                    'ai_review' => $unscored
                        ? 'Chưa có đánh giá tự động. Lý do: Chưa cấu hình API key cho dịch vụ AI. '
                          .'Vui lòng xem xét hồ sơ thủ công.'
                        : $reviews[$band][mt_rand(0, 1)],
                    'hr_feedback' => $feedback,
                    'created_at' => $createdAt,
                    'updated_at' => $status === 'pending' ? $createdAt : $createdAt->copy()->addDays(mt_rand(1, 4)),
                ]);
            }
        }
    }

    // ------------------------------------------------------------------ thông báo

    private function seedNotifications(): void
    {
        // Thông báo cho sinh viên về kết quả các hồ sơ đã có quyết định
        $decided = Application::whereIn('status', ['accepted', 'rejected'])
            ->with('student.user', 'job.company')
            ->latest()
            ->take(60)
            ->get();

        foreach ($decided as $app) {
            $accepted = $app->status === 'accepted';
            Notification::create([
                'user_id' => $app->student->user_id,
                'title' => $accepted ? 'Hồ sơ đã được chấp nhận' : 'Kết quả ứng tuyển',
                'message' => $accepted
                    ? "Hồ sơ ứng tuyển của bạn cho vị trí {$app->job->title} tại "
                      ."{$app->job->company->company_name} đã được chấp nhận!"
                    : "Rất tiếc, hồ sơ ứng tuyển của bạn cho vị trí {$app->job->title} tại "
                      ."{$app->job->company->company_name} chưa phù hợp ở lần này.",
                'type' => $accepted ? 'success' : 'danger',
                'url' => '/dashboard',
                'is_read' => mt_rand(1, 100) <= 45,
                'created_at' => $app->updated_at,
                'updated_at' => $app->updated_at,
            ]);
        }

        // Thông báo cho doanh nghiệp về các hồ sơ mới nhận
        $fresh = Application::where('status', 'pending')
            ->with('student.user', 'job.company.user')
            ->latest()
            ->take(35)
            ->get();

        foreach ($fresh as $app) {
            Notification::create([
                'user_id' => $app->job->company->user_id,
                'title' => 'Ứng viên mới',
                'message' => "{$app->student->user->name} vừa ứng tuyển vào vị trí {$app->job->title}.",
                'type' => 'info',
                'url' => '/company/applications',
                'is_read' => mt_rand(1, 100) <= 30,
                'created_at' => $app->created_at,
                'updated_at' => $app->created_at,
            ]);
        }

        // Thông báo cho quản trị viên
        $admin = User::where('role', 'admin')->first();
        $pendingJobs = Job::where('is_approved', false)->count();
        $pendingUsers = User::where('is_active', false)->count();

        Notification::create([
            'user_id' => $admin->id,
            'title' => 'Có tin tuyển dụng chờ kiểm duyệt',
            'message' => "Hiện có {$pendingJobs} tin tuyển dụng đang chờ được phê duyệt.",
            'type' => 'warning',
            'url' => '/admin/jobs',
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $admin->id,
            'title' => 'Có tài khoản chờ phê duyệt',
            'message' => "Hiện có {$pendingUsers} tài khoản tổ chức đang chờ được xét duyệt.",
            'type' => 'warning',
            'url' => '/admin/users',
            'is_read' => false,
        ]);
    }

    // ------------------------------------------------------------------ tổng kết

    private function summary(): void
    {
        $rows = [
            ['Người dùng',        User::count()],
            ['Trường đại học',    University::count()],
            ['Doanh nghiệp',      Company::count()],
            ['Sinh viên',         Student::count()],
            ['Nhân viên tuyển dụng', Hiring::count()],
            ['Giáo vụ',           AcademicAffair::count()],
            ['Tin tuyển dụng',    Job::count().' (chờ duyệt: '.Job::where('is_approved', false)->count().')'],
            ['Hồ sơ ứng tuyển',   Application::count()],
            ['  – chưa chấm điểm', Application::whereNull('ai_score')->count()],
            ['CV đã tải lên',     Resume::count()],
            ['Quan hệ hợp tác',   Collaboration::count()],
            ['Workshop',          Workshop::count()],
            ['Thông báo',         Notification::count()],
        ];

        $this->command->newLine();
        $this->command->table(['Dữ liệu', 'Số lượng'], $rows);
        $this->command->info('Mật khẩu của MỌI tài khoản demo: password');
        $this->command->line('  Quản trị viên : admin@demo.local');
        $this->command->line('  Doanh nghiệp  : hr.fpt@demo.local   (nhân sự: ts.fpt@demo.local)');
        $this->command->line('  Trường học    : humg@demo.local     (giáo vụ: vp.humg@demo.local)');
        $this->command->line('  Sinh viên     : an.nv01@demo.local');
    }
}
