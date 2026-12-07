import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../core/app_theme.dart';
import '../core/khmer_enums.dart';
import '../models/attendance.dart';
import '../models/schedule.dart';
import '../services/sms_api_service.dart';
import '../widgets/attendance_toggle_row.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';

class TeacherAttendanceScreen extends StatefulWidget {
  const TeacherAttendanceScreen({
    super.key,
    this.initialClassId,
    this.initialScheduleId,
  });

  final int? initialClassId;
  final int? initialScheduleId;

  @override
  State<TeacherAttendanceScreen> createState() =>
      _TeacherAttendanceScreenState();
}

class _TeacherAttendanceScreenState extends State<TeacherAttendanceScreen> {
  bool _loadingClasses = true;
  bool _loadingRoster = false;
  bool _submitting = false;
  String? _error;

  List<SchoolClassModel> _classes = const [];
  int? _selectedClassId;
  int? _selectedScheduleId;
  DateTime _selectedDate = DateTime.now();
  List<AttendanceRosterRow> _roster = [];

  @override
  void initState() {
    super.initState();
    _selectedClassId = widget.initialClassId;
    _selectedScheduleId = widget.initialScheduleId;
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadClasses());
  }

  String get _dateString => DateFormat('yyyy-MM-dd').format(_selectedDate);

  Future<void> _loadClasses() async {
    final api = context.read<SmsApiService>();
    setState(() {
      _loadingClasses = true;
      _error = null;
    });

    try {
      final classes = await api.fetchClasses();
      if (!mounted) return;

      int? chosen = _selectedClassId;
      if (chosen == null || !classes.any((c) => c.id == chosen)) {
        chosen = classes.isNotEmpty ? classes.first.id : null;
      }

      setState(() {
        _classes = classes;
        _selectedClassId = chosen;
        _loadingClasses = false;
      });

      if (chosen != null) {
        await _loadRoster();
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loadingClasses = false;
        });
      }
    }
  }

  Future<void> _loadRoster() async {
    final classId = _selectedClassId;
    if (classId == null) return;
    final api = context.read<SmsApiService>();

    setState(() {
      _loadingRoster = true;
      _error = null;
    });

    try {
      final rows = await api.fetchAttendanceRoster(
        classId: classId,
        date: _dateString,
        scheduleId: _selectedScheduleId,
      );
      if (mounted) {
        setState(() {
          _roster = rows;
          _loadingRoster = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loadingRoster = false;
        });
      }
    }
  }

  void _markAllPresent() {
    setState(() {
      for (final row in _roster) {
        row.status = AttendanceStatus.present;
      }
    });
  }

  Future<void> _editNote(AttendanceRosterRow row) async {
    final controller = TextEditingController(text: row.note ?? '');
    final saved = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => Padding(
        padding: EdgeInsets.fromLTRB(
          16,
          16,
          16,
          MediaQuery.of(ctx).viewInsets.bottom + 20,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'កំណត់ចំណាំ៖ ${row.studentName}',
              style: Theme.of(ctx).textTheme.titleMedium,
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              maxLines: 3,
              decoration: const InputDecoration(
                hintText: 'បញ្ចូលមូលហេតុ ឬកំណត់ចំណាំ...',
              ),
            ),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(controller.text.trim()),
              child: const Text('រក្សាទុកកំណត់ចំណាំ'),
            ),
          ],
        ),
      ),
    );
    controller.dispose();
    if (saved != null && mounted) {
      setState(() => row.note = saved.isEmpty ? null : saved);
    }
  }

  Future<void> _submit() async {
    final classId = _selectedClassId;
    if (classId == null || _roster.isEmpty) return;

    setState(() => _submitting = true);
    final api = context.read<SmsApiService>();

    try {
      final count = await api.submitAttendanceBatch(
        classId: classId,
        attendanceDate: _dateString,
        scheduleId: _selectedScheduleId,
        rows: _roster,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('បានរក្សាទុកវត្តមានសិស្សចំនួន $count នាក់ដោយជោគជ័យ'),
        ),
      );
      await _loadRoster();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.toString())),
        );
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _pickDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime.now().subtract(const Duration(days: 30)),
      lastDate: DateTime.now().add(const Duration(days: 7)),
    );
    if (picked != null && mounted) {
      setState(() => _selectedDate = picked);
      await _loadRoster();
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loadingClasses) {
      return const LoadingState();
    }

    if (_error != null && _classes.isEmpty) {
      return ErrorState(message: _error, onRetry: _loadClasses);
    }

    if (_classes.isEmpty) {
      return const EmptyState(
        icon: Icons.class_outlined,
        title: 'មិនទាន់មានថ្នាក់រៀនទទួលបន្ទុកទេ',
      );
    }

    return Column(
      children: [
        Container(
          color: AppTheme.card,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            children: [
              Row(
                children: [
                  Expanded(
                    child: DropdownButtonFormField<int>(
                      initialValue: _selectedClassId,
                      decoration: const InputDecoration(
                        labelText: 'ថ្នាក់រៀន',
                        contentPadding: EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 10,
                        ),
                      ),
                      items: _classes
                          .map(
                            (c) => DropdownMenuItem<int>(
                              value: c.id,
                              child: Text('${c.name} (${c.code})'),
                            ),
                          )
                          .toList(),
                      onChanged: (val) {
                        if (val != null) {
                          setState(() {
                            _selectedClassId = val;
                            _selectedScheduleId = null;
                          });
                          _loadRoster();
                        }
                      },
                    ),
                  ),
                  const SizedBox(width: 10),
                  OutlinedButton.icon(
                    onPressed: _pickDate,
                    icon: const Icon(Icons.calendar_month_outlined, size: 18),
                    label: Text(_dateString, style: AppTheme.tabularNumber),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(48, 48),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Text(
                    'សិស្សសរុប៖ ${_roster.length} នាក់',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                  const Spacer(),
                  TextButton.icon(
                    onPressed: _roster.isEmpty || _submitting
                        ? null
                        : _markAllPresent,
                    icon: const Icon(Icons.done_all_rounded, size: 18),
                    label: const Text('ដាក់វត្តមានទាំងអស់'),
                  ),
                ],
              ),
            ],
          ),
        ),
        const Divider(height: 1),
        Expanded(
          child: _loadingRoster
              ? const LoadingState(variant: LoadingVariant.skeletonList)
              : _error != null
              ? ErrorState(message: _error, onRetry: _loadRoster)
              : _roster.isEmpty
              ? const EmptyState(
                  icon: Icons.people_outline_rounded,
                  title: 'មិនទាន់មានសិស្សសកម្មក្នុងថ្នាក់នេះទេ',
                )
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: _roster.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final row = _roster[index];
                    return AttendanceToggleRow(
                      rollNumber: row.rollNumber ?? '${index + 1}',
                      studentName: row.studentName,
                      studentCode: row.studentCode,
                      status: row.status,
                      note: row.note,
                      disabled: _submitting,
                      onChangeStatus: (st) => setState(() => row.status = st),
                      onPressNote: () => _editNote(row),
                    );
                  },
                ),
        ),
        if (_roster.isNotEmpty)
          SafeArea(
            top: false,
            child: Container(
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
              decoration: const BoxDecoration(
                color: AppTheme.card,
                border: Border(top: BorderSide(color: AppTheme.border)),
              ),
              child: SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _submitting ? null : _submit,
                  icon: _submitting
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.save_outlined),
                  label: Text(
                    _submitting ? 'កំពុងរក្សាទុក...' : 'រក្សាទុកវត្តមាន',
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
