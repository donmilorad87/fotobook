/// Where a gallery upload is: [current] of [total] pictures, with a line of text for the user.
class UploadProgress {
  final int current;
  final int total;
  final String status;

  const UploadProgress(this.current, this.total, this.status);
}

typedef ProgressReport = void Function(int current, int total, String status);

/// Keeps the progress of running gallery uploads outside any screen, so an upload goes on when the user leaves
/// the gallery and the right progress is shown when they come back.
class UploadTracker {
  final void Function() _onChanged;
  final Map<int, UploadProgress> _running = {};
  final Map<int, String> _errors = {};

  UploadTracker(this._onChanged);

  /// Progress of the gallery's running upload, or null when it is not uploading.
  UploadProgress? progressFor(int galleryId) => _running[galleryId];

  /// Why the gallery's last upload failed, or null.
  String? errorFor(int galleryId) => _errors[galleryId];

  void dismissError(int galleryId) {
    if (_errors.remove(galleryId) != null) _onChanged();
  }

  /// Runs [job] as the upload of [galleryId]. Returns true when it finished, false when it failed (the reason is
  /// then in [errorFor]) or when that gallery is already uploading.
  Future<bool> run(int galleryId, Future<void> Function(ProgressReport report) job) async {
    assert(galleryId > 0);
    if (_running.containsKey(galleryId)) return false;

    _errors.remove(galleryId);
    _running[galleryId] = const UploadProgress(0, 0, 'Starting...');
    _onChanged();

    try {
      await job((current, total, status) {
        assert(current >= 0 && current <= total);
        _running[galleryId] = UploadProgress(current, total, status);
        _onChanged();
      });
      return true;
    } catch (error) {
      _errors[galleryId] = error.toString();
      return false;
    } finally {
      _running.remove(galleryId);
      _onChanged();
    }
  }
}
