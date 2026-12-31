import 'package:dio/dio.dart';

/// Déballe l'enveloppe `{ data, meta? }` de l'API Pléchap.
T envelopeData<T, J>(Response<dynamic> response, T Function(J json) parse) {
  final body = response.data;
  if (body is Map<String, dynamic> && body.containsKey('data')) {
    return parse(body['data'] as J);
  }
  return parse(body as J);
}

/// Extrait une liste depuis une réponse potentiellement paginée.
/// Gère `{data: [...]}`, `{data: {data: [...], meta, links}}` et
/// la pagination Laravel (`current_page`, `last_page`, `total`).
class PageResult<T> {
  const PageResult({required this.items, this.currentPage, this.lastPage, this.total});

  final List<T> items;
  final int? currentPage;
  final int? lastPage;
  final int? total;

  bool get hasMore => lastPage != null && currentPage != null && currentPage! < lastPage!;

  static PageResult<T> parse<T>(
    dynamic json,
    T Function(Map<String, dynamic>) itemParser,
  ) {
    if (json is List) {
      return PageResult(
        items: [for (final e in json) if (e is Map<String, dynamic>) itemParser(e)],
      );
    }
    if (json is Map<String, dynamic>) {
      final rawItems = json['data'];
      final items = rawItems is List
          ? [
              for (final e in rawItems)
                if (e is Map<String, dynamic>) itemParser(e),
            ]
          : <T>[];
      final meta = json['meta'];
      final metaMap = meta is Map<String, dynamic> ? meta : json;
      return PageResult(
        items: items,
        currentPage: metaMap['current_page'] as int?,
        lastPage: metaMap['last_page'] as int?,
        total: metaMap['total'] as int?,
      );
    }
    return const PageResult(items: []);
  }
}
