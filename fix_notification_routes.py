from pathlib import Path

path = Path(r'c:\Users\Laith qabalan\Desktop\Projec12\routes\api.php')
text = path.read_text(encoding='utf-8')
old_block = "\n\nRoute::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student');\nRoute::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:student');\nRoute::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:teacher');\nRoute::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:teacher');\n\n\n"
new_block = "\n\nRoute::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student,teacher');\nRoute::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:student,teacher');\n\n"
if old_block in text:
    text = text.replace(old_block, new_block)
else:
    # in case of slightly different whitespace, do a looser replace
    text = text.replace("Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student');\n", "")
    text = text.replace("Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:student');\n", "")
    text = text.replace("Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:teacher');\n", "")
    text = text.replace("Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:teacher');\n", "")
    if "Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student,teacher');\n" not in text:
        text += new_block
path.write_text(text, encoding='utf-8')
print('patched notifications routes')
