import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:muzayen/data/account_store.dart';
import 'package:muzayen/data/home_slide.dart';

class SupportChoice {
  const SupportChoice({
    required this.id,
    required this.label,
    this.labelEn,
    this.isOther = false,
    this.requiresBooking = false,
  });

  factory SupportChoice.fromJson(Map<String, dynamic> json) => SupportChoice(
        id: (json['id'] as num).toInt(),
        label: '${json['label'] ?? ''}',
        labelEn: _text(json['label_en']),
        isOther: json['is_other'] == true,
        requiresBooking: json['requires_booking'] == true,
      );

  final int id;
  final String label;
  final String? labelEn;
  final bool isOther;
  final bool requiresBooking;

  String labelFor(bool english) {
    if (english && labelEn != null && labelEn!.trim().isNotEmpty) {
      return labelEn!;
    }
    return label;
  }

  @override
  bool operator ==(Object other) =>
      other is SupportChoice && other.id == id;

  @override
  int get hashCode => id.hashCode;
}

class ComplaintBooking {
  const ComplaintBooking({
    required this.id,
    required this.label,
    this.labelEn,
    this.serviceName,
    this.salonName,
  });

  factory ComplaintBooking.fromJson(Map<String, dynamic> json) => ComplaintBooking(
        id: (json['id'] as num).toInt(),
        label: '${json['label'] ?? ''}',
        labelEn: _text(json['label_en']),
        serviceName: _text(json['service_name']),
        salonName: _text(json['salon_name']),
      );

  final int id;
  final String label;
  final String? labelEn;
  final String? serviceName;
  final String? salonName;

  String labelFor(bool english) {
    if (english && labelEn != null && labelEn!.trim().isNotEmpty) {
      return labelEn!;
    }
    return label;
  }
}

class SupportTicketReply {
  const SupportTicketReply({
    required this.id,
    required this.body,
    required this.isStaff,
    this.createdAt,
  });

  factory SupportTicketReply.fromJson(Map<String, dynamic> json) =>
      SupportTicketReply(
        id: (json['id'] as num).toInt(),
        body: '${json['body'] ?? ''}',
        isStaff: json['is_staff'] == true,
        createdAt: json['created_at'] as String?,
      );

  final int id;
  final String body;
  final bool isStaff;
  final String? createdAt;
}

class SupportTicketItem {
  const SupportTicketItem({
    required this.id,
    required this.topicLabel,
    required this.status,
    required this.replies,
    this.topicCustom,
    this.serviceLabel,
    this.salonLabel,
    this.message,
    this.createdAt,
  });

  factory SupportTicketItem.fromJson(Map<String, dynamic> json) {
    final repliesRaw = json['replies'];
    final replies = repliesRaw is List
        ? repliesRaw
            .whereType<Map<String, dynamic>>()
            .map(SupportTicketReply.fromJson)
            .toList()
        : const <SupportTicketReply>[];

    return SupportTicketItem(
      id: (json['id'] as num).toInt(),
      topicLabel: '${json['topic_label'] ?? ''}',
      topicCustom: _text(json['topic_custom']),
      serviceLabel: _text(json['service_label']),
      salonLabel: _text(json['salon_label']),
      message: _text(json['message']),
      status: '${json['status'] ?? 'new'}',
      createdAt: json['created_at'] as String?,
      replies: replies,
    );
  }

  final int id;
  final String topicLabel;
  final String? topicCustom;
  final String? serviceLabel;
  final String? salonLabel;
  final String? message;
  final String status;
  final String? createdAt;
  final List<SupportTicketReply> replies;
}

class SupportForm {
  const SupportForm({
    required this.topicLabel,
    required this.relatedLabel,
    required this.successMessage,
    required this.topics,
    required this.related,
    required this.complaintBookings,
    this.topicLabelEn,
    this.relatedLabelEn,
    this.bookingLabel,
    this.bookingLabelEn,
    this.successMessageEn,
  });

  factory SupportForm.fromJson(Map<String, dynamic> json) {
    List<SupportChoice> list(Object? value) => value is List
        ? value
            .whereType<Map<String, dynamic>>()
            .map(SupportChoice.fromJson)
            .toList()
        : const [];

    List<ComplaintBooking> bookings(Object? value) => value is List
        ? value
            .whereType<Map<String, dynamic>>()
            .map(ComplaintBooking.fromJson)
            .toList()
        : const [];

    return SupportForm(
      topicLabel: '${json['topic_label'] ?? 'موضوع الرسالة'}',
      topicLabelEn: _text(json['topic_label_en']),
      relatedLabel: '${json['related_label'] ?? 'يتعلق بـ'}',
      relatedLabelEn: _text(json['related_label_en']),
      bookingLabel: _text(json['booking_label']) ?? 'الخدمة / الحجز',
      bookingLabelEn: _text(json['booking_label_en']) ?? 'Service / booking',
      successMessage:
          '${json['success_message'] ?? 'سيتم التواصل معك خلال 48 ساعة.'}',
      successMessageEn: _text(json['success_message_en']),
      topics: list(json['topics']),
      related: list(json['related']),
      complaintBookings: bookings(json['complaint_bookings']),
    );
  }

  final String topicLabel;
  final String? topicLabelEn;
  final String relatedLabel;
  final String? relatedLabelEn;
  final String? bookingLabel;
  final String? bookingLabelEn;
  final String successMessage;
  final String? successMessageEn;
  final List<SupportChoice> topics;
  final List<SupportChoice> related;
  final List<ComplaintBooking> complaintBookings;

  String topicLabelFor(bool english) =>
      english && (topicLabelEn ?? '').trim().isNotEmpty
          ? topicLabelEn!
          : topicLabel;

  String relatedLabelFor(bool english) =>
      english && (relatedLabelEn ?? '').trim().isNotEmpty
          ? relatedLabelEn!
          : relatedLabel;

  String bookingLabelFor(bool english) =>
      english && (bookingLabelEn ?? '').trim().isNotEmpty
          ? bookingLabelEn!
          : (bookingLabel ?? 'الخدمة / الحجز');

  String successFor(bool english) =>
      english && (successMessageEn ?? '').trim().isNotEmpty
          ? successMessageEn!
          : successMessage;
}

class SupportContactApi {
  static Future<SupportForm> Function() loadForm = _loadForm;
  static Future<List<SupportTicketItem>> Function() loadTickets = _loadTickets;
  static Future<String> Function({
    required int topicOptionId,
    String? topicCustom,
    int? relatedOptionId,
    String? relatedCustom,
    int? bookingId,
    String? message,
  }) send = _send;

  static void useDefault() {
    loadForm = _loadForm;
    loadTickets = _loadTickets;
    send = _send;
  }

  static Future<SupportForm> _loadForm() async {
    final token = AccountStore.instance.token;
    final headers = <String, String>{'Accept': 'application/json'};
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    final response = await http
        .get(
          Uri.parse('${SlidesApi.baseUrl}/api/support/form'),
          headers: headers,
        )
        .timeout(const Duration(seconds: 12));
    if (response.statusCode != 200) {
      throw Exception('support form ${response.statusCode}');
    }
    return SupportForm.fromJson(
      jsonDecode(response.body) as Map<String, dynamic>,
    );
  }

  static Future<List<SupportTicketItem>> _loadTickets() async {
    final token = AccountStore.instance.token;
    if (token == null || token.isEmpty) {
      throw Exception('login required');
    }
    final response = await http
        .get(
          Uri.parse('${SlidesApi.baseUrl}/api/support/tickets'),
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer $token',
          },
        )
        .timeout(const Duration(seconds: 12));
    if (response.statusCode != 200) {
      throw Exception('support tickets ${response.statusCode}');
    }
    final body = jsonDecode(response.body) as Map<String, dynamic>;
    final data = body['data'];
    if (data is! List) return const [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(SupportTicketItem.fromJson)
        .toList();
  }

  static Future<String> _send({
    required int topicOptionId,
    String? topicCustom,
    int? relatedOptionId,
    String? relatedCustom,
    int? bookingId,
    String? message,
  }) async {
    final token = AccountStore.instance.token;
    if (token == null || token.isEmpty) {
      throw Exception('login required');
    }
    final response = await http
        .post(
          Uri.parse('${SlidesApi.baseUrl}/api/support/tickets'),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': 'Bearer $token',
          },
          body: jsonEncode({
            'topic_option_id': topicOptionId,
            'topic_custom': topicCustom,
            if (relatedOptionId != null) 'related_option_id': relatedOptionId,
            'related_custom': relatedCustom,
            if (bookingId != null) 'booking_id': bookingId,
            'message': message,
          }),
        )
        .timeout(const Duration(seconds: 15));
    final body = jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode != 201) {
      final errors = body['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) return Future.error('${first.first}');
      }
      throw Exception(body['message'] ?? 'send failed');
    }
    final english = AccountStore.instance.isEnglish;
    final ar = '${body['message'] ?? ''}';
    final en = '${body['message_en'] ?? ''}';
    if (english && en.trim().isNotEmpty) return en;
    return ar.isNotEmpty
        ? ar
        : 'تم استلام رسالتك. سيتواصل معك فريق الدعم خلال 48 ساعة.';
  }
}

String? _text(Object? value) {
  final out = value?.toString().trim();
  return out == null || out.isEmpty ? null : out;
}