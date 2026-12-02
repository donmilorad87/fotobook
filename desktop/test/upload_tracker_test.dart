import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/state/upload_tracker.dart';

void main() {
  test('progress of a running upload can be read at any time, by gallery', () async {
    var changes = 0;
    final tracker = UploadTracker(() => changes++);
    final finish = Completer<void>();

    final run = tracker.run(7, (report) async {
      report(3, 56, 'Uploading 3 of 56');
      await finish.future;
    });
    await Future<void>.delayed(Duration.zero);

    expect(tracker.progressFor(7)!.current, 3);
    expect(tracker.progressFor(7)!.total, 56);
    expect(tracker.progressFor(7)!.status, 'Uploading 3 of 56');
    expect(tracker.progressFor(8), isNull, reason: 'another gallery is not uploading');

    finish.complete();
    expect(await run, isTrue);
    expect(tracker.progressFor(7), isNull);
    expect(changes, greaterThanOrEqualTo(3), reason: 'start, progress and end each notify');
  });

  test('a failed upload keeps its error until it is dismissed or retried', () async {
    final tracker = UploadTracker(() {});

    expect(await tracker.run(7, (_) async => throw Exception('server said no')), isFalse);
    expect(tracker.progressFor(7), isNull);
    expect(tracker.errorFor(7), contains('server said no'));

    tracker.dismissError(7);
    expect(tracker.errorFor(7), isNull);

    await tracker.run(7, (_) async => throw Exception('again'));
    expect(await tracker.run(7, (_) async {}), isTrue);
    expect(tracker.errorFor(7), isNull, reason: 'a retry clears the old error');
  });

  test('the same gallery cannot be uploaded twice at the same time', () async {
    final tracker = UploadTracker(() {});
    final finish = Completer<void>();
    var jobsStarted = 0;

    final first = tracker.run(7, (_) async {
      jobsStarted++;
      await finish.future;
    });
    final second = await tracker.run(7, (_) async => jobsStarted++);

    expect(second, isFalse);
    expect(jobsStarted, 1);
    expect(tracker.errorFor(7), isNull, reason: 'the running upload is not reported as failed');
    finish.complete();
    expect(await first, isTrue);
  });
}
