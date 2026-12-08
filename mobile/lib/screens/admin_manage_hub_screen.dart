import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/admin_entities.dart';
import '../models/schedule.dart';
import '../providers/auth_provider.dart';
import '../services/sms_api_service.dart';
import '../widgets/admin_crud_modals.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/status_badge.dart';

enum _ManageSection {
  academicYears('ឆ្នាំសិក្សា', Icons.date_range_rounded),
  classes('ថ្នាក់រៀន', Icons.class_rounded),
  subjects('មុខវិជ្ជា', Icons.menu_book_rounded),
  students('សិស្ស', Icons.groups_rounded),
  teachers('គ្រូបង្រៀន', Icons.badge_rounded),
  parents('អាណាព្យាបាល', Icons.family_restroom_rounded),
  enrollments('ចុះឈ្មោះចូលថ្នាក់', Icons.how_to_reg_rounded),
  users('គណនីអ្នកប្រើ', Icons.manage_accounts_rounded);

  const _ManageSection(this.labelKm, this.icon);
  final String labelKm;
  final IconData icon;
}

class AdminManageHubScreen extends StatefulWidget {
  const AdminManageHubScreen({super.key});

  @override
  State<AdminManageHubScreen> createState() => _AdminManageHubScreenState();
}

class _AdminManageHubScreenState extends State<AdminManageHubScreen> {
  _ManageSection _section = _ManageSection.students;
  final _searchCtrl = TextEditingController();
  int? _classFilterId;

  bool _loading = true;
  String? _error;

  List<AcademicYearModel> _years = const [];
  List<SchoolClassModel> _classes = const [];
  List<SubjectModel> _subjects = const [];
  List<StudentRecordModel> _students = const [];
  List<TeacherRecordModel> _teachers = const [];
  List<ParentRecordModel> _parents = const [];
  List<EnrollmentRecordModel> _enrollments = const [];
  List<UserAccountModel> _users = const [];
  String? _userRoleFilter;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadCurrent());
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadCurrent() async {
    final api = context.read<SmsApiService>();
    final q = _searchCtrl.text.trim();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      switch (_section) {
        case _ManageSection.academicYears:
          _years = await api.fetchAcademicYears();
          break;
        case _ManageSection.classes:
          _classes = await api.fetchClasses(search: q.isEmpty ? null : q);
          break;
        case _ManageSection.subjects:
          _subjects = await api.fetchSubjects(search: q.isEmpty ? null : q);
          break;
        case _ManageSection.students:
          final res = await Future.wait<dynamic>([
            api.fetchStudents(
              search: q.isEmpty ? null : q,
              classId: _classFilterId,
            ),
            if (_classes.isEmpty) api.fetchClasses(),
          ]);
          _students = res[0] as List<StudentRecordModel>;
          if (res.length > 1) _classes = res[1] as List<SchoolClassModel>;
          break;
        case _ManageSection.teachers:
          _teachers = await api.fetchTeachers(search: q.isEmpty ? null : q);
          break;
        case _ManageSection.parents:
          _parents = await api.fetchParents(search: q.isEmpty ? null : q);
          break;
        case _ManageSection.enrollments:
          final res = await Future.wait<dynamic>([
            api.fetchEnrollments(classId: _classFilterId),
            if (_classes.isEmpty) api.fetchClasses(),
          ]);
          _enrollments = res[0] as List<EnrollmentRecordModel>;
          if (res.length > 1) _classes = res[1] as List<SchoolClassModel>;
          break;
        case _ManageSection.users:
          _users = await api.fetchUsers(
            search: q.isEmpty ? null : q,
            role: _userRoleFilter,
          );
          break;
      }
      if (!mounted) return;
      setState(() => _loading = false);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = formatApiError(e);
        _loading = false;
      });
    }
  }

  Future<void> _onAddPressed() async {
    bool ok = false;
    switch (_section) {
      case _ManageSection.academicYears:
        ok = await showAcademicYearDialog(context);
        break;
      case _ManageSection.classes:
        ok = await showSchoolClassDialog(context);
        break;
      case _ManageSection.subjects:
        ok = await showSubjectDialog(context);
        break;
      case _ManageSection.students:
        ok = await showStudentDialog(context);
        break;
      case _ManageSection.teachers:
        ok = await showTeacherDialog(context);
        break;
      case _ManageSection.parents:
        ok = await showParentDialog(context);
        break;
      case _ManageSection.enrollments:
        ok = await showEnrollmentDialog(context);
        break;
      case _ManageSection.users:
        return;
    }
    if (ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('បានបន្ថែម${_section.labelKm}ជោគជ័យ')),
      );
      await _loadCurrent();
    }
  }

  Future<void> _runDelete(
    String itemLabel,
    Future<void> Function() action,
  ) async {
    final confirm = await showConfirmDeleteDialog(
      context,
      title: 'បញ្ជាក់ការលុប',
      message: 'តើអ្នកពិតជាចង់លុប "$itemLabel" មែនទេ?',
    );
    if (!confirm || !mounted) return;
    try {
      await action();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('បានលុបទិន្នន័យជោគជ័យ')),
      );
      await _loadCurrent();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(formatApiError(e))),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final showSearch =
        _section != _ManageSection.academicYears &&
        _section != _ManageSection.enrollments;
    final showClassFilter =
        _section == _ManageSection.students ||
        _section == _ManageSection.enrollments;

    return Column(
      children: [
        // Sub-module selector pills
        SingleChildScrollView(
          key: const Key('manage_hub_section_bar'),
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: Row(
            children: _ManageSection.values.map((sec) {
              final selected = _section == sec;
              return Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                  avatar: Icon(
                    sec.icon,
                    size: 16,
                    color: selected ? AppTheme.primary : AppTheme.textSecondary,
                  ),
                  label: Text(sec.labelKm),
                  selected: selected,
                  onSelected: (_) {
                    setState(() {
                      _section = sec;
                      _searchCtrl.clear();
                      _classFilterId = null;
                    });
                    _loadCurrent();
                  },
                ),
              );
            }).toList(),
          ),
        ),

        // Toolbar: Search / Class Filter + "+ បន្ថែម" button
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
          child: Wrap(
            spacing: 8,
            runSpacing: 8,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              if (showSearch)
                SizedBox(
                  width: 260,
                  child: TextField(
                    controller: _searchCtrl,
                    onSubmitted: (_) => _loadCurrent(),
                    decoration: InputDecoration(
                      hintText: 'ស្វែងរក${_section.labelKm}...',
                      prefixIcon: const Icon(Icons.search_rounded, size: 18),
                      suffixIcon: IconButton(
                        icon: const Icon(Icons.arrow_forward_rounded, size: 18),
                        onPressed: _loadCurrent,
                      ),
                      isDense: true,
                      filled: true,
                      fillColor: AppTheme.card,
                    ),
                  ),
                ),
              if (showClassFilter && _classes.isNotEmpty)
                SizedBox(
                  width: 220,
                  child: DropdownButtonFormField<int?>(
                    initialValue: _classFilterId,
                    isExpanded: true,
                    isDense: true,
                    decoration: const InputDecoration(
                      labelText: 'ច្រោះតាមថ្នាក់',
                      filled: true,
                      fillColor: AppTheme.card,
                    ),
                    items: [
                      const DropdownMenuItem<int?>(
                        value: null,
                        child: Text(
                          'គ្រប់ថ្នាក់ទាំងអស់',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      ..._classes.map(
                        (c) => DropdownMenuItem<int?>(
                          value: c.id,
                          child: Text(
                            '${c.code} — ${c.name}',
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ),
                    ],
                    onChanged: (v) {
                      setState(() => _classFilterId = v);
                      _loadCurrent();
                    },
                  ),
                ),
              if (_section == _ManageSection.users)
                SizedBox(
                  width: 190,
                  child: DropdownButtonFormField<String?>(
                    initialValue: _userRoleFilter,
                    isExpanded: true,
                    isDense: true,
                    decoration: const InputDecoration(
                      labelText: 'ច្រោះតាមតួនាទី',
                      filled: true,
                      fillColor: AppTheme.card,
                    ),
                    items: const [
                      DropdownMenuItem<String?>(
                        value: null,
                        child: Text('គ្រប់តួនាទី'),
                      ),
                      DropdownMenuItem<String?>(
                        value: 'ADMIN',
                        child: Text('អ្នកគ្រប់គ្រង'),
                      ),
                      DropdownMenuItem<String?>(
                        value: 'TEACHER',
                        child: Text('គ្រូបង្រៀន'),
                      ),
                      DropdownMenuItem<String?>(
                        value: 'STUDENT',
                        child: Text('សិស្ស'),
                      ),
                      DropdownMenuItem<String?>(
                        value: 'PARENT',
                        child: Text('អាណាព្យាបាល'),
                      ),
                    ],
                    onChanged: (v) {
                      setState(() => _userRoleFilter = v);
                      _loadCurrent();
                    },
                  ),
                ),
              if (_section != _ManageSection.users)
                FilledButton.icon(
                  key: const Key('manage_hub_add_button'),
                  onPressed: _onAddPressed,
                  icon: const Icon(Icons.add_rounded, size: 18),
                  label: Text('+ បន្ថែម${_section.labelKm}'),
                ),
              if (_section == _ManageSection.enrollments)
                OutlinedButton.icon(
                  key: const Key('manage_hub_bulk_enroll_button'),
                  onPressed: () async {
                    final messenger = ScaffoldMessenger.of(context);
                    final ok = await showEnrollmentDialog(
                      context,
                      initialBulkMode: true,
                    );
                    if (ok && mounted) {
                      messenger.showSnackBar(
                        const SnackBar(
                          content: Text('បានចុះឈ្មោះសិស្សជាក្រុមជោគជ័យ'),
                        ),
                      );
                      await _loadCurrent();
                    }
                  },
                  icon: const Icon(Icons.group_add_outlined, size: 18),
                  label: const Text('ចុះឈ្មោះជាក្រុម'),
                ),
            ],
          ),
        ),

        // Content List
        Expanded(
          child: _loading
              ? LoadingState(message: 'កំពុងផ្ទុក${_section.labelKm}...')
              : _error != null
                  ? ErrorState(message: _error!, onRetry: _loadCurrent)
                  : RefreshIndicator(
                      onRefresh: _loadCurrent,
                      child: _buildList(),
                    ),
        ),
      ],
    );
  }

  Widget _buildList() {
    switch (_section) {
      case _ManageSection.academicYears:
        return _buildAcademicYearsList();
      case _ManageSection.classes:
        return _buildClassesList();
      case _ManageSection.subjects:
        return _buildSubjectsList();
      case _ManageSection.students:
        return _buildStudentsList();
      case _ManageSection.teachers:
        return _buildTeachersList();
      case _ManageSection.parents:
        return _buildParentsList();
      case _ManageSection.enrollments:
        return _buildEnrollmentsList();
      case _ManageSection.users:
        return _buildUsersList();
    }
  }

  Widget _buildAcademicYearsList() {
    if (_years.isEmpty) {
      return _emptyList('មិនទាន់មានឆ្នាំសិក្សាទេ');
    }
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _years.length,
      itemBuilder: (_, i) {
        final y = _years[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: y.isCurrent
                  ? const Color(0xFFD1FAE5)
                  : AppTheme.primarySoft,
              child: Icon(
                Icons.date_range_rounded,
                color: y.isCurrent ? const Color(0xFF059669) : AppTheme.primary,
              ),
            ),
            title: Row(
              children: [
                Text(y.name, style: const TextStyle(fontWeight: FontWeight.w700)),
                if (y.isCurrent) ...[
                  const SizedBox(width: 8),
                  const StatusBadge(label: 'បច្ចុប្បន្ន', tone: StatusTone.success),
                ],
              ],
            ),
            subtitle: Text('${y.startDate} → ${y.endDate}'),
            trailing: Wrap(
              spacing: 4,
              children: [
                if (!y.isCurrent)
                  TextButton(
                    onPressed: () async {
                      try {
                        await api.setCurrentAcademicYear(y.id);
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text('បានកំណត់ ${y.name} ជាឆ្នាំសិក្សាបច្ចុប្បន្ន')),
                        );
                        _loadCurrent();
                      } catch (e) {
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(formatApiError(e))),
                        );
                      }
                    },
                    child: const Text('កំណត់បច្ចុប្បន្ន'),
                  ),
                IconButton(
                  tooltip: 'កែប្រែ',
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: () async {
                    if (await showAcademicYearDialog(context, existing: y) &&
                        mounted) {
                      _loadCurrent();
                    }
                  },
                ),
                IconButton(
                  tooltip: 'លុប',
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () =>
                      _runDelete(y.name, () => api.deleteAcademicYear(y.id)),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildClassesList() {
    if (_classes.isEmpty) return _emptyList('មិនទាន់មានថ្នាក់រៀនទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _classes.length,
      itemBuilder: (_, i) {
        final c = _classes[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Icon(Icons.class_rounded, color: AppTheme.primary),
            ),
            title: Text(
              '${c.code} — ${c.name}',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              'កម្រិត ${c.gradeLevel ?? '—'} • បន្ទប់ ${c.room ?? '—'} • ចំនួន ${c.activeEnrollmentsCount ?? 0}/${c.capacity ?? '—'}'
              '${c.homeroomTeacherName != null ? '\nគ្រូបន្ទុកថ្នាក់៖ ${c.homeroomTeacherName}' : ''}',
            ),
            isThreeLine: c.homeroomTeacherName != null,
            trailing: Wrap(
              spacing: 4,
              children: [
                IconButton(
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: () async {
                    if (await showSchoolClassDialog(context, existing: c) &&
                        mounted) {
                      _loadCurrent();
                    }
                  },
                ),
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () => _runDelete(
                    '${c.code} ${c.name}',
                    () => api.deleteClass(c.id),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildSubjectsList() {
    if (_subjects.isEmpty) return _emptyList('មិនទាន់មានមុខវិជ្ជាទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _subjects.length,
      itemBuilder: (_, i) {
        final s = _subjects[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Icon(Icons.menu_book_rounded, color: AppTheme.primary),
            ),
            title: Text(
              '${s.displayName} (${s.code})',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              'មេគុណ ${s.credits} • ពិន្ទុអតិបរមា ${s.maxScore.toStringAsFixed(0)} • ពិន្ទុជាប់ ${s.passScore.toStringAsFixed(0)}',
            ),
            trailing: Wrap(
              spacing: 4,
              children: [
                IconButton(
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: () async {
                    if (await showSubjectDialog(context, existing: s) &&
                        mounted) {
                      _loadCurrent();
                    }
                  },
                ),
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () =>
                      _runDelete(s.displayName, () => api.deleteSubject(s.id)),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildStudentsList() {
    if (_students.isEmpty) return _emptyList('មិនទាន់មានសិស្សទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _students.length,
      itemBuilder: (_, i) {
        final s = _students[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Text(
                s.displayName.isNotEmpty ? s.displayName[0] : 'S',
                style: const TextStyle(
                  fontWeight: FontWeight.w700,
                  color: AppTheme.primary,
                ),
              ),
            ),
            title: Text(
              '${s.displayName} (${s.studentCode})',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              '${s.genderLabelKm ?? s.gender} • ${s.email ?? s.username ?? '—'} • ${s.phone ?? '—'}',
            ),
            trailing: Wrap(
              spacing: 4,
              children: [
                IconButton(
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: () async {
                    if (await showStudentDialog(context, existing: s) &&
                        mounted) {
                      _loadCurrent();
                    }
                  },
                ),
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () =>
                      _runDelete(s.displayName, () => api.deleteStudent(s.id)),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildTeachersList() {
    if (_teachers.isEmpty) return _emptyList('មិនទាន់មានគ្រូបង្រៀនទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _teachers.length,
      itemBuilder: (_, i) {
        final t = _teachers[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: Color(0xFFD1FAE5),
              child: Icon(Icons.badge_rounded, color: Color(0xFF059669)),
            ),
            title: Text(
              '${t.displayName} (${t.teacherCode})',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              '${t.specialization ?? 'ទូទៅ'} • ${t.email ?? '—'} • ${t.phone ?? '—'}',
            ),
            trailing: Wrap(
              spacing: 4,
              children: [
                IconButton(
                  icon: const Icon(Icons.edit_outlined, size: 20),
                  onPressed: () async {
                    if (await showTeacherDialog(context, existing: t) &&
                        mounted) {
                      _loadCurrent();
                    }
                  },
                ),
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () =>
                      _runDelete(t.displayName, () => api.deleteTeacher(t.id)),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildParentsList() {
    if (_parents.isEmpty) return _emptyList('មិនទាន់មានអាណាព្យាបាលទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _parents.length,
      itemBuilder: (_, i) {
        final p = _parents[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: Padding(
            padding: const EdgeInsets.only(bottom: 6),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFE0F2FE),
                    child: Icon(
                      Icons.family_restroom_rounded,
                      color: Color(0xFF0284C7),
                    ),
                  ),
                  title: Text(
                    p.displayName,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                  subtitle: Text('${p.phone ?? '—'} • ${p.occupation ?? '—'}'),
                  trailing: Wrap(
                    spacing: 4,
                    children: [
                      IconButton(
                        tooltip: 'ភ្ជាប់សិស្ស',
                        icon: const Icon(
                          Icons.link_rounded,
                          color: AppTheme.primary,
                        ),
                        onPressed: () async {
                          if (await showLinkStudentToParentDialog(
                                context,
                                parent: p,
                              ) &&
                              mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text(
                                  'បានភ្ជាប់សិស្សទៅអាណាព្យាបាលជោគជ័យ',
                                ),
                              ),
                            );
                            _loadCurrent();
                          }
                        },
                      ),
                      IconButton(
                        icon: const Icon(Icons.edit_outlined, size: 20),
                        onPressed: () async {
                          if (await showParentDialog(context, existing: p) &&
                              mounted) {
                            _loadCurrent();
                          }
                        },
                      ),
                      IconButton(
                        icon: const Icon(
                          Icons.delete_outline,
                          size: 20,
                          color: Color(0xFFBE123C),
                        ),
                        onPressed: () => _runDelete(
                          p.displayName,
                          () => api.deleteParent(p.id),
                        ),
                      ),
                    ],
                  ),
                ),
                if (p.children.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                    child: Wrap(
                      spacing: 8,
                      runSpacing: 6,
                      children: p.children
                          .map(
                            (c) => InputChip(
                              key: Key('unlink_child_${p.id}_${c.id}'),
                              avatar: const Icon(Icons.person_outline, size: 16),
                              label: Text(
                                '${c.displayName} (${c.relationshipLabelKm ?? c.relationship})',
                                style: const TextStyle(fontSize: 12),
                              ),
                              deleteIcon: const Icon(
                                Icons.link_off_rounded,
                                size: 16,
                                color: Color(0xFFBE123C),
                              ),
                              deleteButtonTooltipMessage: 'ផ្តាច់ទំនាក់ទំនងសិស្ស',
                              onDeleted: () async {
                                final confirm = await showConfirmDeleteDialog(
                                  context,
                                  title: 'ផ្តាច់ទំនាក់ទំនងសិស្ស',
                                  message:
                                      'តើអ្នកពិតជាចង់ផ្តាច់ "${c.displayName}" ចេញពី "${p.displayName}" មែនទេ?',
                                );
                                if (!confirm || !mounted) return;
                                try {
                                  await api.unlinkStudentParent(
                                    studentId: c.id,
                                    parentId: p.id,
                                  );
                                  if (!mounted) return;
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(
                                      content: Text('បានផ្តាច់ទំនាក់ទំនងជោគជ័យ'),
                                    ),
                                  );
                                  await _loadCurrent();
                                } catch (e) {
                                  if (!mounted) return;
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(content: Text(formatApiError(e))),
                                  );
                                }
                              },
                            ),
                          )
                          .toList(),
                    ),
                  ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildEnrollmentsList() {
    if (_enrollments.isEmpty) return _emptyList('មិនទាន់មានការចុះឈ្មោះចូលថ្នាក់ទេ');
    final api = context.read<SmsApiService>();
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _enrollments.length,
      itemBuilder: (_, i) {
        final e = _enrollments[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Icon(Icons.how_to_reg_rounded, color: AppTheme.primary),
            ),
            title: Text(
              '${e.studentName} (${e.studentCode})',
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              'ថ្នាក់ ${e.classCode} — ${e.className} • ${e.academicYearName ?? ''} • ${e.enrolledAt ?? ''}',
            ),
            trailing: Wrap(
              spacing: 6,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                StatusBadge(
                  label: e.statusLabelKm ?? e.status,
                  tone: EnrollmentStatus.fromCode(e.status).tone,
                ),
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 20,
                    color: Color(0xFFBE123C),
                  ),
                  onPressed: () => _runDelete(
                    '${e.studentName} (${e.classCode})',
                    () => api.deleteEnrollment(e.id),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Future<void> _openResetPasswordDialog(UserAccountModel u) async {
    final api = context.read<SmsApiService>();
    final passCtrl = TextEditingController();
    var saving = false;
    String? errorText;

    final ok = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) => AlertDialog(
          title: Text(
            'Reset Password៖ ${u.fullName}',
            style: const TextStyle(fontWeight: FontWeight.w700),
          ),
          content: SizedBox(
            width: 400,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (errorText != null) ...[
                  Text(
                    errorText!,
                    style: const TextStyle(
                      color: Color(0xFFBE123C),
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(
                  controller: passCtrl,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួ)',
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.of(ctx).pop(false),
              child: const Text('បោះបង់'),
            ),
            FilledButton(
              onPressed: saving
                  ? null
                  : () async {
                      if (passCtrl.text.length < 8) {
                        setDialogState(
                          () => errorText =
                              'ពាក្យសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៨ តួអក្សរ',
                        );
                        return;
                      }
                      setDialogState(() {
                        saving = true;
                        errorText = null;
                      });
                      try {
                        await api.resetUserPassword(
                          userId: u.id,
                          newPassword: passCtrl.text,
                        );
                        if (ctx.mounted) Navigator.of(ctx).pop(true);
                      } catch (e) {
                        setDialogState(() {
                          saving = false;
                          errorText = formatApiError(e);
                        });
                      }
                    },
              child: const Text('កំណត់ឡើងវិញ'),
            ),
          ],
        ),
      ),
    );

    passCtrl.dispose();
    if (ok == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('បានកំណត់ពាក្យសម្ងាត់ថ្មីសម្រាប់ ${u.fullName}'),
        ),
      );
    }
  }

  Widget _buildUsersList() {
    if (_users.isEmpty) return _emptyList('មិនមានគណនីអ្នកប្រើប្រាស់ទេ');
    final api = context.read<SmsApiService>();
    final currentUserId = context.read<AuthProvider?>()?.user?.id;

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _users.length,
      itemBuilder: (_, i) {
        final u = _users[i];
        final roleEnum = UserRole.fromCode(u.role);
        final statusEnum = UserStatus.fromCode(u.status);
        final isSelf = currentUserId != null && currentUserId == u.id;

        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: CircleAvatar(
              backgroundColor: u.isActive
                  ? AppTheme.primarySoft
                  : const Color(0xFFFFE4E6),
              child: Icon(
                u.isActive ? Icons.person_outline : Icons.block_rounded,
                color: u.isActive ? AppTheme.primary : const Color(0xFFBE123C),
              ),
            ),
            title: Row(
              children: [
                Expanded(
                  child: Text(
                    u.fullName,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                const SizedBox(width: 6),
                StatusBadge(label: roleEnum.labelKm, tone: roleEnum.tone),
              ],
            ),
            subtitle: Text(
              '${u.username} • ${u.email}\nស្ថានភាព៖ ${statusEnum.labelKm}',
            ),
            isThreeLine: true,
            trailing: Wrap(
              spacing: 4,
              children: [
                IconButton(
                  key: Key('admin_reset_password_${u.id}'),
                  tooltip: 'Reset Password',
                  icon: const Icon(
                    Icons.lock_reset_rounded,
                    color: AppTheme.primary,
                  ),
                  onPressed: () => _openResetPasswordDialog(u),
                ),
                if (!isSelf)
                  IconButton(
                    key: Key('admin_toggle_status_${u.id}'),
                    tooltip: u.isActive ? 'ផ្អាកគណនី' : 'បើកដំណើរការ',
                    icon: Icon(
                      u.isActive
                          ? Icons.pause_circle_outline_rounded
                          : Icons.play_circle_outline_rounded,
                      color: u.isActive
                          ? const Color(0xFFBE123C)
                          : const Color(0xFF059669),
                    ),
                    onPressed: () async {
                      final nextStatus = u.isActive ? 'SUSPENDED' : 'ACTIVE';
                      try {
                        await api.updateUserStatus(
                          userId: u.id,
                          status: nextStatus,
                        );
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              u.isActive
                                  ? 'បានផ្អាកគណនី ${u.fullName}'
                                  : 'បានបើកដំណើរការគណនី ${u.fullName}',
                            ),
                          ),
                        );
                        await _loadCurrent();
                      } catch (e) {
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(formatApiError(e))),
                        );
                      }
                    },
                  ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _emptyList(String title) {
    return ListView(
      children: [
        const SizedBox(height: 60),
        EmptyState(
          icon: _section.icon,
          title: title,
          description: 'ចុចប៊ូតុង "+ បន្ថែម${_section.labelKm}" ដើម្បីបង្កើតទិន្នន័យថ្មី។',
        ),
      ],
    );
  }
}
