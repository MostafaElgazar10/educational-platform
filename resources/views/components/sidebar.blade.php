<div class="sidebar">

    <div class="sidebar-title">
        القائمة الرئيسية
    </div>

    @if(auth()->user()->role === 'admin')

        <a href="{{ route('admin.dashboard') }}" class="sidebar-link">الرئيسية</a>
        <a href="{{ route('admin.students.index') }}" class="sidebar-link">إدارة الطلاب</a>
        <a href="{{ route('admin.teachers.index') }}" class="sidebar-link">إدارة المعلمين</a>
        <a href="{{ route('admin.stages.index') }}" class="sidebar-link">المراحل الدراسية</a>
        <a href="{{ route('admin.grades.index') }}" class="sidebar-link">الصفوف الدراسية</a>
        <a href="{{ route('admin.subjects.index') }}" class="sidebar-link">المواد الدراسية</a>
        <a href="{{ route('admin.books.index') }}" class="sidebar-link">إدارة الكتب</a>
        <a href="{{ route('admin.activity-logs.index') }}" class="sidebar-link">سجل النشاط</a>
        <a href="{{ route('admin.activity-dashboard') }}" class="sidebar-link">مراقبة النشاط</a>
        <a href="#" class="sidebar-link">إدارة الامتحانات</a>

    @elseif(auth()->user()->role === 'teacher')

        <a href="{{ route('teacher.dashboard') }}" class="sidebar-link">الرئيسية</a>
        <a href="{{ route('teacher.books.index') }}" class="sidebar-link">كتبي</a>
        <a href="#" class="sidebar-link">امتحاناتي</a>
        <a href="#" class="sidebar-link">نتائج الطلاب</a>

    @elseif(auth()->user()->role === 'student')

        <a href="{{ route('student.dashboard') }}" class="sidebar-link">الرئيسية</a>
        <a href="{{ route('student.subjects.index') }}" class="sidebar-link">المواد الدراسية</a>
        <a href="#" class="sidebar-link">الكتب</a>
        <a href="#" class="sidebar-link">الامتحانات</a>
        <a href="#" class="sidebar-link">نتائجي</a>

    @endif

</div>
