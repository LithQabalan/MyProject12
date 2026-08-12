# 👍 Likes & Delete Replies System

## ✅ نظام الإعجابات وحذف الردود مع Broadcasting الفوري

تم إضافة نظام متكامل للإعجابات على الردود وحذف الردود مع **Real-time Broadcasting** باستخدام Reverb.

---

## 🎯 الميزات الجديدة

### 1. ❤️ إعجابات الردود
- ✅ Student و Teacher يمكنهما الإعجاب بالردود
- ✅ Toggle Like/Unlike بـ single endpoint
- ✅ منع الإعجاب المتكرر (unique constraint)
- ✅ Real-time updates للإعجابات

### 2. 🗑️ حذف الردود
- ✅ كل مستخدم يمكنه حذف ردوده فقط
- ✅ حذف آمن مع التحقق من الصلاحيات
- ✅ Real-time removal من الـ UI
- ✅ Cascade delete للـ likes

---

## 📡 Broadcasting Events

### 1. `reply-liked`
```json
{
  "reply_id": 1,
  "likes_count": 2
}
```
**When:** User likes a reply  
**Channel:** `comment.{commentId}`

### 2. `reply-unliked`
```json
{
  "reply_id": 1,
  "likes_count": 1
}
```
**When:** User removes like  
**Channel:** `comment.{commentId}`

### 3. `reply-deleted`
```json
{
  "reply_id": 1,
  "comment_id": 1
}
```
**When:** Reply is deleted  
**Channel:** `comment.{commentId}`

---

## 🔌 API Endpoints

### Toggle Like/Unlike Reply
```http
POST /api/replies/{replyId}/toggle-like
Authorization: Bearer {token}

Response:
{
  "status": "liked",          // or "unliked"
  "likes_count": 5
}
```

### Delete Reply
```http
DELETE /api/replies/{replyId}
Authorization: Bearer {token}

Response:
{
  "message": "Reply deleted successfully"
}
```

---

## 💻 Frontend Implementation

### Vue 3 Component Example

```vue
<script setup>
import { ref, onMounted, computed } from 'vue';

const replies = ref([]);
const userId = ref(null);
const userType = ref('student');

onMounted(() => {
  loadReplies();
  subscribeToUpdates();
});

const loadReplies = async () => {
  const response = await fetch(
    `/api/comments/${commentId.value}/replies`,
    { headers: { 'Authorization': `Bearer ${token}` } }
  );
  const data = await response.json();
  replies.value = data.data;
};

const subscribeToUpdates = () => {
  window.Echo.channel(`comment.${commentId.value}`)
    // Listen to new replies
    .listen('new-reply', (event) => {
      replies.value.unshift(event);
    })
    // Listen to likes
    .listen('reply-liked', (event) => {
      updateReplyLikes(event.reply_id, event.likes_count);
    })
    .listen('reply-unliked', (event) => {
      updateReplyLikes(event.reply_id, event.likes_count);
    })
    // Listen to deletions
    .listen('reply-deleted', (event) => {
      replies.value = replies.value.filter(r => r.id !== event.reply_id);
    });
};

const toggleLike = async (replyId) => {
  const response = await fetch(
    `/api/replies/${replyId}/toggle-like`,
    {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json'
      }
    }
  );
  const data = await response.json();
  console.log(data.status); // "liked" or "unliked"
};

const deleteReply = async (replyId) => {
  if (!confirm('Are you sure?')) return;
  
  const response = await fetch(`/api/replies/${replyId}`, {
    method: 'DELETE',
    headers: { 'Authorization': `Bearer ${token}` }
  });
  
  if (response.ok) {
    replies.value = replies.value.filter(r => r.id !== replyId);
  }
};

const isLikedByMe = (reply) => {
  return reply.likes?.some(l => 
    l.user_id === userId.value && l.user_type === userType.value
  );
};
</script>

<template>
  <div class="replies">
    <div v-for="reply in replies" :key="reply.id" class="reply">
      <div class="reply-content">
        <p>{{ reply.content }}</p>
        <small>{{ reply.commenter_type }} • {{ reply.created_at }}</small>
      </div>

      <div class="reply-actions">
        <!-- Like Button -->
        <button
          @click="toggleLike(reply.id)"
          :class="{ liked: isLikedByMe(reply) }"
          class="like-btn"
        >
          👍 {{ reply.likes_count || 0 }}
        </button>

        <!-- Delete Button (only for own replies) -->
        <button
          v-if="reply.coommenter_id === userId"
          @click="deleteReply(reply.id)"
          class="delete-btn"
        >
          🗑️ Delete
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.reply {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  border: 1px solid #ddd;
  border-radius: 8px;
  margin-bottom: 1rem;
}

.reply-content p {
  margin: 0;
}

.reply-actions {
  display: flex;
  gap: 0.5rem;
}

.like-btn {
  background: #f0f0f0;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  cursor: pointer;
}

.like-btn.liked {
  background: #ffd700;
  font-weight: bold;
}

.delete-btn {
  background: #ff6b6b;
  color: white;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  cursor: pointer;
}
</style>
```

---

## 📁 الملفات المُنشأة/المُعدّلة

### ✨ ملفات جديدة
```
database/migrations/
├── 2026_06_01_215114_create_likes_table.php    ✅ Likes schema

app/Models/
├── Like.php                                    ✅ Like model

app/Events/
├── ReplyLiked.php                              ✅ Like broadcast event
├── ReplyUnliked.php                            ✅ Unlike broadcast event
├── ReplyDeleted.php                            ✅ Delete broadcast event

tests/
├── test_likes_delete.php                       ✅ Test file
```

### 📝 ملفات معدّلة
```
app/Models/Reply.php
├── Added likes() relationship
├── Added isLikedBy() method
├── Added likesCount() method

app/ReplyService.php
├── Added toggleLike() method
├── Added deleteReply() method

app/Http/Controllers/ReplyController.php
├── Added toggleLike() action
├── Added delete() action

routes/api.php
├── POST /api/replies/{id}/toggle-like
├── DELETE /api/replies/{id}
```

---

## 🗄️ Database Schema

### Likes Table
```sql
CREATE TABLE likes (
  id: BIGINT PRIMARY KEY
  reply_id: BIGINT FOREIGN KEY -> replies.id (CASCADE)
  user_id: BIGINT
  user_type: ENUM('student', 'teacher')
  unique: (reply_id, user_id, user_type)
  created_at, updated_at: TIMESTAMP
);
```

### Key Constraints
- ✅ Foreign Key to replies with CASCADE delete
- ✅ Unique constraint prevents duplicate likes
- ✅ Automatic deletion with reply deletion

---

## 🧪 Test Results

```
✅ Create 2 Replies
✅ Add Multiple Likes
✅ Check Like Count
✅ Like/Unlike Toggle
✅ Delete Reply
✅ Verify Cascade Delete
✅ Broadcasting Events Fired
```

---

## 📊 API Usage Flow

```
User Action              API Endpoint                  Event Broadcast
─────────────────────────────────────────────────────────────────
Click Like           POST /replies/1/toggle-like      reply-liked
Click Unlike         POST /replies/1/toggle-like      reply-unliked
Click Delete         DELETE /replies/1                reply-deleted
```

---

## 🔒 Security Checks

### Authorization
- ✅ All endpoints require `auth:sanctum` middleware
- ✅ Only reply owner can delete reply
- ✅ Users can like/unlike any reply

### Validation
- ✅ Reply must exist before like/delete
- ✅ User_id matches authenticated user
- ✅ Prevent duplicate likes with unique constraint

---

## 🚀 Complete Workflow

```javascript
// 1. Load initial replies
GET /api/comments/1/replies → returns replies array

// 2. Subscribe to real-time updates
Echo.channel('comment.1').listen('new-reply', ...)
                         .listen('reply-liked', ...)
                         .listen('reply-unliked', ...)
                         .listen('reply-deleted', ...)

// 3. User interactions
POST /api/replies/1/toggle-like    → reply-liked/unliked
DELETE /api/replies/1              → reply-deleted

// 4. Real-time UI updates via events
```

---

## 💡 Advanced Features

### Get Reply Likes Count
```php
$reply = Reply::find(1);
echo $reply->likesCount();  // 5
```

### Check if User Liked
```php
$isLiked = $reply->isLikedBy($userId, 'student');
```

### Get All Likes for Reply
```php
$likes = $reply->likes;  // Collection of Like models
```

---

## 📝 Migration Notes

Ensure migrations run in order:
1. ✅ `create_comments_table`
2. ✅ `create_replies_table`
3. ✅ `create_likes_table` (new)

---

## 🎯 Next Steps

- [ ] Add edit reply functionality
- [ ] Add comment likes
- [ ] Add notification system
- [ ] Add moderation tools
- [ ] Add analytics

---

## ✅ Summary

- ✅ Likes system with toggle
- ✅ Delete functionality with authorization
- ✅ 3 broadcast events
- ✅ Real-time UI updates
- ✅ Cascade deletes
- ✅ Full documentation
- ✅ Test cases included

🎉 **Production Ready!**
