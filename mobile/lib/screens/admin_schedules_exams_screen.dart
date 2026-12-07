import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../core/api_client.dart';
import '../core/app_theme.dart';
import '../models/academics.dart';
import '../models/schedule.dart';
import '../services/sms_api_service.dart';
import '../widgets/empty_state.dart';
import '../widgets/error_state.dart';
import '../widgets/loading_state.dart';
import '../widgets/schedule_card.dart';

class AdminSchedulesExamsScreen extends StatefulWidget {
  const AdminSchedulesExamsScreen({super.key});

  @override
  State<AdminSchedulesExamsScreen> createState() =>
      _AdminSchedulesExamsScreenState();
}

class _AdminSchedulesExamsScreenState extends State<AdminSchedulesExamsScreen> {
  int _segment = 0; // 0 = Schedules, 1 = Exam Sessions
  bool _loading = true;
  String? _error;
  List<ScheduleModel> _schedules = const [];
  List<ExamSessionModel> _exams = const [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final api = context.read<SmsApiService>();
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final results = await Future.wait<dynamic>([
        api.fetchSchedules(),
        api.fetchExamSessions(),
      ]);
      if (!mounted) return;
      setState(() {
        _schedules = results[0] as List<ScheduleModel>;
        _exams = results[1] as List<ExamSessionModel>;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'មិនអាចផ្ទុកកាលវិភាគ និងការប្រឡងបានទេ';
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const LoadingState(message: 'កំពុងផ្ទុកកាលវិភាគសាលា...');
    }
    if (_error != null) {
      return ErrorState(message: _error!, onRetry: _load);
    }

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
          child: SegmentedButton<int>(
            segments: [
              ButtonSegment(
                value: 0,
                icon: const Icon(Icons.calendar_today_outlined),
                label: Text('កាលវិភាគ (${_schedules.length})'),
              ),
              ButtonSegment(
                value: 1,
                icon: const Icon(Icons.quiz_outlined),
                label: Text('ការប្រឡង (${_exams.length})'),
              ),
            ],
            selected: {_segment},
            onSelectionChanged: (sel) => setState(() => _segment = sel.first),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: _load,
            child: _segment == 0 ? _buildSchedules() : _buildExams(),
          ),
        ),
      ],
    );
  }

  Widget _buildSchedules() {
    if (_schedules.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 80),
          EmptyState(
            icon: Icons.calendar_today_outlined,
            title: 'មិនទាន់មានកាលវិភាគសិក្សាទេ',
            description: 'សូមបង្កើតកាលវិភាគនៅលើ Web Admin Portal។',
          ),
        ],
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _schedules.length,
      itemBuilder: (context, index) {
        final s = _schedules[index];
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: ScheduleCard(
            startTime: s.startTime,
            endTime: s.endTime,
            subjectName: '${s.subjectName} (${s.classCode})',
            subtitle: 'ថ្ងៃ${s.dayLabelKm} • គ្រូ៖ ${s.teacherName}',
            room: s.room,
          ),
        );
      },
    );
  }

  Widget _buildExams() {
    if (_exams.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 80),
          EmptyState(
            icon: Icons.quiz_outlined,
            title: 'មិនទាន់មានកាលវិភាគប្រឡងទេ',
            description: 'សូមបង្កើតកាលវិភាគប្រឡងនៅលើ Web Admin Portal។',
          ),
        ],
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _exams.length,
      itemBuilder: (context, index) {
        final ex = _exams[index];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(
              backgroundColor: AppTheme.primarySoft,
              child: Icon(Icons.event_note_rounded, color: AppTheme.primary),
            ),
            title: Text(
              ex.title,
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
            subtitle: Text(
              'ថ្នាក់ ${ex.classCode ?? '—'} • ${ex.subjectName ?? '—'}\n${ex.examDate} (${ex.startTime}–${ex.endTime}) • បន្ទប់ ${ex.room ?? '—'}',
            ),
            isThreeLine: true,
          ),
        );
      },
    );
  }
}
