from pathlib import Path
path = Path(r'c:\Users\Laith qabalan\Desktop\Projec12\routes\api.php')
text = path.read_text(encoding='utf-8')
# Remove malformed notification lines if present
text = text.replace("Route::get('/notifications', [NotificationsController]::class, 'index'])->middleware('auth:student');\n", "")
text = text.replace("Route::post('/notifications/{id}/read', [NotificationsController]::class, 'markRead'])->middleware('auth:student');\n", "")
text = text.replace("Route::get('/notifications', [NotificationsController]::class, 'index'])->middleware('auth:teacher');\n", "")
text = text.replace("Route::post('/notifications/{id}/read', [NotificationsController]::class, 'markRead'])->middleware('auth:teacher');\n", "")
# Insert student routes inside student auth group
student_block = "    //progress routes\n    Route::post('/progress', [LessonProgressController::class, 'update']);\n  \n});\n"
student_insert = "    //progress routes\n    Route::post('/progress', [LessonProgressController::class, 'update']);\n    Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:student');\n    Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:student');\n  \n});\n"
text = text.replace(student_block, student_insert)
# Insert teacher routes inside teacher auth group
teacher_block = "    //Route progress report for instructor\n    Route::get('/students-report', [LessonProgressController::class, 'getInstructorStudentsReport']);\n});\n\nRoute::prefix('admin')->middleware('auth:student')->group(function () {\n"
teacher_insert = "    //Route progress report for instructor\n    Route::get('/students-report', [LessonProgressController::class, 'getInstructorStudentsReport']);\n    Route::get('/notifications', [NotificationsController::class, 'index'])->middleware('auth:teacher');\n    Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])->middleware('auth:teacher');\n});\n\nRoute::prefix('admin')->middleware('auth:student')->group(function () {\n"
text = text.replace(teacher_block, teacher_insert)
path.write_text(text, encoding='utf-8')
print('routes fixed')
