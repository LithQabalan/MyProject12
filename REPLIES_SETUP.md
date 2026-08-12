# 📨 Replies Broadcasting with Reverb

## ✅ نظام الردود مع Reverb جاهز!

تم إكمال تكامل نظام الردود (Replies) مع **Laravel Reverb** للـ real-time broadcasting. الردود الجديدة تُبث مباشرة للـ clients المتصلين على قناة التعليق.

---

## 🚀 البدء السريع

### 1. شغل الـ Reverb Server
```bash
php artisan reverb:start
```

### 2. شغل Laravel Server
```bash
php artisan serve
```

### 3. اختبر الـ Broadcasting
```bash
php test_replies.php      # اختبار الردود
```

---

## 🏗️ البنية التقنية

### Database Schema
```sql
CREATE TABLE replies (
  id: BIGINT PRIMARY KEY
  comment_id: BIGINT FOREIGN KEY -> comments.id
  coommenter_id: BIGINT (User/Teacher ID)
  commenter_type: ENUM('student', 'teacher')
  content: TEXT
  created_at, updated_at: TIMESTAMP
);
```

### Broadcast Channel
```
Channel Pattern: comment.{comment_id}
Event: new-reply
Data: { id, content, coommenter_id, commenter_type, comment_id, created_at }
```

---

## 📡 API Endpoints

### 1. الحصول على الردود
```http
GET /api/comments/{commentId}/replies
Authorization: Bearer {token}

Response:
{
  "data": [
    {
      "id": 1,
      "content": "رد على التعليق",
      "coommenter_id": 1,
      "commenter_type": "student",
      "comment_id": 1,
      "created_at": "2026-06-01T21:46:19"
    }
  ],
  "links": {...},
  "meta": {"total": 1, "per_page": 10}
}
```

### 2. إضافة رد من الطالب
```http
POST /api/comments/{commentId}/replies/user
Authorization: Bearer {student_token}
Content-Type: application/json

Body:
{
  "content": "رد الطالب على التعليق"
}

Response:
{
  "id": 1,
  "content": "رد الطالب على التعليق",
  "coommenter_id": 1,
  "commenter_type": "student",
  "comment_id": 1,
  "created_at": "2026-06-01T21:46:19"
}
```

### 3. إضافة رد من المعلم
```http
POST /api/comments/{commentId}/replies/teacher
Authorization: Bearer {teacher_token}
Content-Type: application/json

Body:
{
  "content": "إجابة المعلم"
}
```

---

## 💻 Frontend Integration (Vue/React)

### الاستماع للردود (Vue 3 مثال)
```vue
<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const commentId = ref(1);
const replies = ref([]);

onMounted(() => {
  // استقبال الردود الحالية
  fetch(`/api/comments/${commentId.value}/replies`, {
    headers: { 'Authorization': `Bearer ${token}` }
  })
    .then(r => r.json())
    .then(data => replies.value = data.data);

  // الاستماع للردود الجديدة
  window.Echo.channel(`comment.${commentId.value}`)
    .listen('new-reply', (event) => {
      replies.value.push(event);
      console.log('New reply:', event);
    });
});

onUnmounted(() => {
  window.Echo.leave(`comment.${commentId.value}`);
});
</script>

<template>
  <div class="replies">
    <div v-for="reply in replies" :key="reply.id" class="reply">
      <p>{{ reply.content }}</p>
      <small>{{ reply.commenter_type }} - {{ reply.created_at }}</small>
    </div>
  </div>
</template>
```

---

## 🔧 الملفات المنشأة/المعدلة

| الملف | الوصف |
|------|-------|
| `app/Events/NewReply.php` | Event للـ broadcasting مع ShouldBroadcast |
| `app/Models/Reply.php` | Reply Model |
| `app/Interfaces/ReplyInterfaces.php` | Interface لـ ReplyRepository |
| `app/Repository/ReplyRepository.php` | Data access layer |
| `app/ReplyService.php` | Business logic مع broadcasting |
| `app/Http/Controllers/ReplyController.php` | API Controller |
| `routes/api.php` | API Routes للـ replies |
| `routes/channels.php` | Broadcasting channel: `comment.{commentId}` |
| `database/migrations/.../create_replies_table.php` | Schema موجود |

---

## 📊 Broadcast Event Structure

### Event: `new-reply`
```php
class NewReply implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [new Channel('comment.' . $this->reply->comment_id)];
    }

    public function broadcastAs(): string
    {
        return 'new-reply';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->reply->id,
            'content' => $this->reply->content,
            'coommenter_id' => $this->reply->coommenter_id,
            'commenter_type' => $this->reply->commenter_type,
            'comment_id' => $this->reply->comment_id,
            'created_at' => $this->reply->created_at,
        ];
    }
}
```

---

## 🧪 الاختبار

### اختبارات متاحة
- ✅ `test_replies.php` - اختبار شامل للـ Replies broadcasting

### شغل الاختبار
```bash
php test_replies.php
```

---

## 🔄 العلاقات بين Comments و Replies

```
Video (1) ──→ (Many) Comments
                  ↓
                  ├─ Comment
                  │   └─ (Many) Replies
                  │       └─ Reply
                  │
                  └─ Comment
                      └─ (Many) Replies
                          └─ Reply
```

### Database Relationships
```php
// Video
$video->comments();  // One to Many

// Comment
$comment->replies();  // One to Many
$comment->video();    // Belongs To

// Reply
$reply->comment();    // Belongs To
```

---

## 📡 Broadcasting Channels

### Comments Channel
```
Pattern: video.{video_id}
Event: new-comment
Used: لـ broadcasting التعليقات الجديدة
```

### Replies Channel
```
Pattern: comment.{comment_id}
Event: new-reply
Used: لـ broadcasting الردود الجديدة على تعليق معين
```

---

## 🎯 العلاقات بين القنوات

```
User connected to video.1
    ↓
User sees new comments on video 1
    ↓
User clicks on a comment
    ↓
User subscribes to comment.1 channel
    ↓
User sees new replies on that comment
```

---

## 💡 مثال عملي كامل

### Backend (Laravel)
```php
// إنشاء تعليق
$comment = Comment::create([
    'video_id' => 1,
    'commenter_id' => $user->id,
    'commenter_type' => 'student',
    'content' => 'سؤال جيد',
]);
// Broadcasting: video.1 → new-comment

// إضافة رد على التعليق
$reply = Reply::create([
    'comment_id' => $comment->id,
    'coommenter_id' => $teacher->id,
    'commenter_type' => 'teacher',
    'content' => 'إجابة',
]);
// Broadcasting: comment.{comment_id} → new-reply
```

### Frontend (Vue 3)
```javascript
// الاستماع للتعليقات
Echo.channel('video.1').listen('new-comment', (comment) => {
  comments.push(comment);
  // إضافة التعليق للـ UI
});

// عند النقر على تعليق، الاستماع للردود
Echo.channel(`comment.${comment.id}`).listen('new-reply', (reply) => {
  replies.push(reply);
  // إضافة الرد للـ UI
});
```

---

## ⚙️ الإعدادات

### .env
```env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=850413
REVERB_APP_KEY=ta77c1jrhwfazfa1v0mq
REVERB_APP_SECRET=dajp4knwwyzdbdjcr3fi
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http
```

### routes/channels.php
```php
Broadcast::channel('comment.{commentId}', function ($user, $commentId) {
    return true; // Allow all authenticated users
});
```

---

## 🚨 استكشاف الأخطاء

**Problem:** Channel not receiving messages
```bash
# Solution: تأكد من subscription للـ channel
Echo.channel('comment.1').listen('new-reply', handler);
```

**Problem:** Broadcasting not working
```bash
# Solution: فعّل debug mode
BROADCAST_CONNECTION=reverb
php artisan reverb:start --debug
```

---

## 📚 الملخص النهائي

✅ **نظام الردود الكامل:**
- ✓ Database Schema
- ✓ Models & Relationships
- ✓ Services & Repositories
- ✓ API Controllers
- ✓ Broadcasting Events
- ✓ Real-time Channels
- ✓ Frontend Integration Guide
- ✓ Test Cases

🎉 **النظام جاهز للإنتاج!**

---

## 🔗 Links & Resources

- Comments Setup: See `COMMENTS_SETUP.md`
- Test File: `test_replies.php`
- API Routes: `routes/api.php`
- Broadcasting Channels: `routes/channels.php`
