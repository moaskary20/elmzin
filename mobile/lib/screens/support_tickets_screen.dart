import 'package:flutter/material.dart';

import '../data/account_store.dart';
import '../data/support_contact.dart';
import '../theme/settings_tone.dart';

class SupportTicketsScreen extends StatefulWidget {
  const SupportTicketsScreen({super.key});

  @override
  State<SupportTicketsScreen> createState() => _SupportTicketsScreenState();
}

class _SupportTicketsScreenState extends State<SupportTicketsScreen> {
  var _loading = true;
  String? _error;
  List<SupportTicketItem> _tickets = const [];

  bool get _english => AccountStore.instance.isEnglish;

  String _t(String ar, String en) => _english ? en : ar;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final tickets = await SupportContactApi.loadTickets();
      if (!mounted) return;
      setState(() {
        _tickets = tickets;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = _t('تعذر تحميل الطلبات.', 'Could not load your requests.');
      });
    }
  }

  String _statusLabel(String status) => switch (status) {
    'in_progress' => _t('قيد المتابعة', 'In progress'),
    'closed' => _t('مغلقة', 'Closed'),
    _ => _t('جديدة', 'New'),
  };

  @override
  Widget build(BuildContext context) {
    final tone = SettingsTone.of(AccountStore.instance.darkMode);
    return Directionality(
      textDirection: _english ? TextDirection.ltr : TextDirection.rtl,
      child: Scaffold(
        backgroundColor: tone.background,
        appBar: AppBar(
          backgroundColor: tone.background,
          foregroundColor: tone.text,
          title: Text(
            _t('طلبات الدعم', 'Support requests'),
            style: const TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
        body: _loading
            ? Center(child: CircularProgressIndicator(color: tone.accent))
            : _error != null
            ? Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(_error!, style: TextStyle(color: tone.muted)),
                    TextButton(
                      onPressed: _load,
                      child: Text(
                        _t('إعادة المحاولة', 'Retry'),
                        style: TextStyle(color: tone.accent),
                      ),
                    ),
                  ],
                ),
              )
            : _tickets.isEmpty
            ? Center(
                child: Text(
                  _t('لا توجد رسائل بعد.', 'No messages yet.'),
                  style: TextStyle(color: tone.muted),
                ),
              )
            : RefreshIndicator(
                color: tone.accent,
                onRefresh: _load,
                child: ListView.builder(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                  itemCount: _tickets.length,
                  itemBuilder: (context, index) {
                    final ticket = _tickets[index];
                    return Card(
                      color: tone.panel,
                      margin: const EdgeInsets.only(bottom: 12),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                        side: BorderSide(color: tone.line),
                      ),
                      child: ExpansionTile(
                        key: Key('support-ticket-${ticket.id}'),
                        title: Text(
                          ticket.topicCustom?.isNotEmpty == true
                              ? ticket.topicCustom!
                              : ticket.topicLabel,
                          style: TextStyle(
                            color: tone.text,
                            fontWeight: FontWeight.w800,
                            fontSize: 14,
                          ),
                        ),
                        subtitle: Text(
                          [
                            if (ticket.serviceLabel != null)
                              ticket.serviceLabel!,
                            _statusLabel(ticket.status),
                          ].join(' · '),
                          style: TextStyle(color: tone.muted, fontSize: 12),
                        ),
                        children: [
                          if (ticket.message != null &&
                              ticket.message!.isNotEmpty)
                            Padding(
                              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                              child: Align(
                                alignment: AlignmentDirectional.centerStart,
                                child: Text(
                                  ticket.message!,
                                  style: TextStyle(
                                    color: tone.text,
                                    height: 1.4,
                                  ),
                                ),
                              ),
                            ),
                          for (final reply in ticket.replies)
                            Padding(
                              padding: const EdgeInsets.fromLTRB(
                                16,
                                0,
                                16,
                                10,
                              ),
                              child: Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: reply.isStaff
                                      ? tone.accent.withValues(alpha: 0.12)
                                      : tone.background,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: tone.line),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      reply.isStaff
                                          ? _t('رد الإدارة', 'Admin reply')
                                          : _t('أنت', 'You'),
                                      style: TextStyle(
                                        color: tone.accent,
                                        fontWeight: FontWeight.w700,
                                        fontSize: 12,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      reply.body,
                                      style: TextStyle(
                                        color: tone.text,
                                        height: 1.45,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                        ],
                      ),
                    );
                  },
                ),
              ),
      ),
    );
  }
}