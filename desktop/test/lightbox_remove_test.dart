import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:fotobook_desktop/models/picture.dart';
import 'package:fotobook_desktop/widgets/lightbox.dart';

Picture picture(int id) => Picture(
      id: id,
      galleryId: 1,
      filePath: '/nowhere/IMG_$id.jpg',
      fileName: 'IMG_$id.jpg',
      fileSize: 1,
      width: 10,
      height: 10,
      createdAt: DateTime(2026),
    );

Future<void> openLightbox(WidgetTester tester, {Future<bool> Function(Picture)? onRemove}) async {
  await tester.pumpWidget(MaterialApp(
    home: Builder(
      builder: (context) => TextButton(
        onPressed: () => Lightbox.show(context, pictures: [picture(1), picture(2)], initialIndex: 0, onRemove: onRemove),
        child: const Text('open'),
      ),
    ),
  ));
  await tester.tap(find.text('open'));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('removing in the lightbox shows the next picture, and closes after the last one', (tester) async {
    final removed = <int>[];
    await openLightbox(tester, onRemove: (p) async {
      removed.add(p.id);
      return true;
    });
    expect(find.text('1 / 2'), findsOneWidget);

    await tester.tap(find.byTooltip('Remove from gallery (Delete)'));
    await tester.pumpAndSettle();
    expect(removed, [1]);
    expect(find.text('IMG_2.jpg'), findsOneWidget);
    expect(find.text('1 / 1'), findsOneWidget);

    await tester.tap(find.byTooltip('Remove from gallery (Delete)'));
    await tester.pumpAndSettle();
    expect(removed, [1, 2]);
    expect(find.byType(Lightbox), findsNothing);
  });

  testWidgets('a cancelled removal keeps the picture', (tester) async {
    await openLightbox(tester, onRemove: (_) async => false);

    await tester.tap(find.byTooltip('Remove from gallery (Delete)'));
    await tester.pumpAndSettle();

    expect(find.text('1 / 2'), findsOneWidget);
  });

  testWidgets('there is no remove button when removing is not allowed', (tester) async {
    await openLightbox(tester);

    expect(find.byTooltip('Remove from gallery (Delete)'), findsNothing);
  });
}
