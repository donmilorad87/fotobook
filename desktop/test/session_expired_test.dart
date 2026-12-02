import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/services/api_service.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

void main() {
  ApiService apiAnswering(int status, String body) {
    return ApiService(client: MockClient((_) async => http.Response(body, status)))..baseUrl = 'https://example.com/api';
  }

  const invalidToken = '{"error":"Unauthorized","message":"Invalid API token."}';

  test('a rejected token reports the expired session once and explains it', () async {
    final api = apiAnswering(401, invalidToken)..setToken('stale-token');
    var expired = 0;
    api.onUnauthorized = () => expired++;

    await expectLater(
      api.getGalleries(),
      throwsA(isA<ApiException>().having((e) => e.message, 'message', sessionExpiredMessage)),
    );
    // Requests still in flight when the token was dropped must not report it again.
    await expectLater(api.getGalleries(), throwsA(isA<ApiException>()));

    expect(expired, 1);
  });

  test('a wrong password at login is not an expired session', () async {
    final api = apiAnswering(401, '{"error":"Invalid credentials","message":"The provided email or password is incorrect."}');
    var expired = 0;
    api.onUnauthorized = () => expired++;

    await expectLater(
      api.login('a@example.com', 'wrong'),
      throwsA(isA<ApiException>().having((e) => e.message, 'message', 'The provided email or password is incorrect.')),
    );
    expect(expired, 0);
  });

  test('other errors keep the session', () async {
    final api = apiAnswering(500, '{"message":"Server error"}')..setToken('good-token');
    var expired = 0;
    api.onUnauthorized = () => expired++;

    await expectLater(api.getGalleries(), throwsA(isA<ApiException>()));
    expect(expired, 0);
  });
}
