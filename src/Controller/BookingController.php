<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Service;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/bookings', name: 'api_bookings_')]
class BookingController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $data = json_decode($request->getContent(), true);

        if (empty($data['service_id']) || empty($data['date'])) {
            return new JsonResponse(['error' => 'Missing required fields'], Response::HTTP_BAD_REQUEST);
        }

        $service = $entityManager->getRepository(Service::class)->find($data['service_id']);
        if (!$service) {
            return new JsonResponse(['error' => 'Service not found'], Response::HTTP_NOT_FOUND);
        }

        if ($service->getAuthor()->getId() === $user->getId()) {
            return new JsonResponse(['error' => 'You cannot book your own service'], Response::HTTP_BAD_REQUEST);
        }

        $booking = new Booking();
        $booking->setClient($user);
        $booking->setService($service);
        try {
            $booking->setBookingDate(new \DateTime($data['date']));
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Invalid date format'], Response::HTTP_BAD_REQUEST);
        }
        $booking->setStatus('PENDING');

        $entityManager->persist($booking);
        $entityManager->flush();

        return new JsonResponse([
            'status' => 'Booking request sent successfully!',
            'booking_id' => $booking->getId(),
            'current_status' => $booking->getStatus()
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}/status', name: 'update_status', methods: ['PATCH'])]
    public function updateStatus(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $booking = $entityManager->getRepository(Booking::class)->find($id);
        if (!$booking) {
            return new JsonResponse(['error' => 'Booking not found'], Response::HTTP_NOT_FOUND);
        }

        if ($booking->getService()->getAuthor()->getId() !== $user->getId()) {
            return new JsonResponse(['error' => 'Only the service provider can change the status'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);
        if (empty($data['status']) || !in_array($data['status'], ['ACCEPTED', 'REFUSED'])) {
            return new JsonResponse(['error' => 'Invalid or missing status (Must be ACCEPTED or REFUSED)'], Response::HTTP_BAD_REQUEST);
        }

        $booking->setStatus($data['status']);
        $entityManager->flush();

        return new JsonResponse([
            'status' => 'Booking status updated successfully!',
            'booking_id' => $booking->getId(),
            'new_status' => $booking->getStatus()
        ], Response::HTTP_OK);
    }
}