<?php

namespace App\Notifications;

use App\Models\CourseSectionsContent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentGraded extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public  CourseSectionsContent $assignment,
    )
    {
        //
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'broadcast', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Assignment has just been graded',
            'body' => $this->body(),
            'url' => $this->url(),
            'icon' => 'fa-pen-circle',
            'course_id' => $this->assignment->courseSection->course_id,
            'content_id' => $this->assignment->id
        ];
    }

    private function body(): string
    {
        $course = $this->assignment->courseSection->course;

        return "{$this->assignment->content_name} in {$course->name} has been graded at {$this->assignment->updated_at->format('M j \a\t g:i A')}. Check it out! here";
    }

    private function url(): string
    {
        return route('course.grades', $this->assignment->courseSection->course_id);
    }
}
