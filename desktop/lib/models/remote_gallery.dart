/// A gallery that exists on the server but has no copy in this app: uploaded from another computer,
/// or removed from this one. It is only listed; its original pictures are not here.
class RemoteGallery {
  final int webGalleryId;
  final String name;
  final String slug;
  final String? deviceName; // null when uploaded before device names were saved
  final int pictureCount;

  const RemoteGallery({
    required this.webGalleryId,
    required this.name,
    required this.slug,
    required this.deviceName,
    required this.pictureCount,
  });

  factory RemoteGallery.fromJson(Map<String, dynamic> json) {
    final deviceName = (json['device_name'] as String?)?.trim();

    return RemoteGallery(
      webGalleryId: json['id'] as int,
      name: json['name'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      deviceName: deviceName == null || deviceName.isEmpty ? null : deviceName,
      pictureCount: json['picture_count'] as int? ?? 0,
    );
  }

  bool _isFrom(String thisDevice) => deviceName?.toLowerCase() == thisDevice.toLowerCase();

  /// Short tag for the gallery list; [thisDevice] is this computer's name.
  String label(String thisDevice) {
    if (deviceName == null) return 'Not on this computer';
    if (_isFrom(thisDevice)) return 'Not in the app';
    return 'Uploaded from "$deviceName"';
  }

  /// One sentence explaining where the original pictures are and what the user can do.
  String info(String thisDevice) {
    if (deviceName == null) {
      return 'This gallery is on the server but not in the app on this computer. '
          'Process its orders on the computer it was uploaded from.';
    }
    if (_isFrom(thisDevice)) {
      return 'This gallery was uploaded from this computer but is no longer in the app. '
          'Import its folder again under the same name to process its orders here.';
    }
    return 'This gallery was not uploaded from this computer ("$thisDevice"). '
        'Its original pictures are on "$deviceName": process its orders there.';
  }
}

/// The server's galleries ([webGalleries], as GET /galleries returns them) that have no local copy;
/// [localWebGalleryIds] are the server ids of the galleries this app holds.
List<RemoteGallery> galleriesNotOnThisDevice(List<Map<String, dynamic>> webGalleries, Set<int> localWebGalleryIds) {
  return webGalleries
      .where((gallery) => !localWebGalleryIds.contains(gallery['id']))
      .map(RemoteGallery.fromJson)
      .toList();
}
